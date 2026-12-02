<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\Plat;
use App\Exception\QuantiteInvalideException;

/** Décompose les plats (ingrédients + préparations de base) en besoins d’ingrédients, en unité de base. */
final class RecetteService
{
    public const EPSILON = 0.0005;

    /**
     * @return array<int, array{ingredient: Ingredient, quantite: float}> indexé et trié par id d’ingrédient
     */
    public function besoins(Plat $plat, float $portions = 1.0): array
    {
        $besoins = [];
        foreach ($plat->getIngredients() as $ligne) {
            $this->cumuler($besoins, $ligne->ingredient, $ligne->quantiteBase() * $portions);
        }
        foreach ($plat->getPreparations() as $lp) {
            $prep = $lp->preparation;
            if ($prep->rendementQuantite <= 0) {
                throw new QuantiteInvalideException(sprintf('Le rendement de la préparation « %s » doit être positif.', $prep->nom));
            }
            $facteur = $lp->quantiteBase() / $prep->rendementQuantite;
            foreach ($prep->getLignes() as $l) {
                $this->cumuler($besoins, $l->ingredient, $l->quantiteBase() * $facteur * $portions);
            }
        }
        ksort($besoins);

        return $besoins;
    }

    /** Coût matière d’un plat au coût moyen pondéré courant. */
    public function coutMatiere(Plat $plat, float $portions = 1.0): float
    {
        $cout = 0.0;
        foreach ($this->besoins($plat, $portions) as $b) {
            $cout += $b['quantite'] * $b['ingredient']->coutMoyenUnitaire;
        }

        return round($cout, 4);
    }

    /**
     * Ingrédients manquants pour préparer ensemble $portions de chacun des plats donnés.
     *
     * @param iterable<Plat> $plats
     *
     * @return list<string>
     */
    public function manquants(iterable $plats, int $portions = 1): array
    {
        $total = [];
        foreach ($plats as $plat) {
            foreach ($this->besoins($plat, (float) $portions) as $id => $b) {
                $this->cumuler($total, $b['ingredient'], $b['quantite']);
            }
        }
        $manquants = [];
        foreach ($total as $b) {
            if ($b['ingredient']->stockActuel + self::EPSILON < $b['quantite']) {
                $manquants[] = sprintf(
                    '%s (manque %s %s)',
                    $b['ingredient']->nom,
                    rtrim(rtrim(number_format($b['quantite'] - $b['ingredient']->stockActuel, 2, '.', ''), '0'), '.'),
                    $b['ingredient']->uniteBase->value
                );
            }
        }

        return $manquants;
    }

    public function estDisponible(Plat $plat, int $portions = 1): bool
    {
        return [] === $this->manquants([$plat], $portions);
    }

    /** @param array<int, array{ingredient: Ingredient, quantite: float}> $besoins */
    private function cumuler(array &$besoins, Ingredient $ingredient, float $quantite): void
    {
        $cle = $ingredient->getId() ?? spl_object_id($ingredient);
        $actuel = $besoins[$cle]['quantite'] ?? 0.0;
        $besoins[$cle] = ['ingredient' => $ingredient, 'quantite' => round($actuel + $quantite, 3)];
    }
}
