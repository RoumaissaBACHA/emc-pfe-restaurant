<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\AllergenesPlat;
use App\Entity\Ingredient;
use App\Entity\Plat;
use App\Enum\Allergene;
use App\Enum\StatutAllergenes;

/**
 * Allergènes d’un plat = union des allergènes de tous ses ingrédients (directs et issus des préparations).
 * Jamais de « sans allergène » par défaut : une information absente ou incohérente est signalée.
 */
final class AllergeneResolver
{
    public function pourPlat(Plat $plat): AllergenesPlat
    {
        $ingredients = [];
        foreach ($plat->getIngredients() as $l) {
            $ingredients[spl_object_id($l->ingredient)] = $l->ingredient;
        }
        foreach ($plat->getPreparations() as $lp) {
            foreach ($lp->preparation->getLignes() as $l) {
                $ingredients[spl_object_id($l->ingredient)] = $l->ingredient;
            }
        }

        $allergenes = [];
        $inconnus = [];
        $averifier = [];
        foreach ($ingredients as $ingredient) {
            $info = $this->pourIngredient($ingredient);
            foreach ($info['allergenes'] as $a) {
                $allergenes[$a->value] = $a;
            }
            if ($info['inconnu']) {
                $inconnus[] = $ingredient->nom;
            }
            if ($info['averifier']) {
                $averifier[] = $ingredient->nom;
            }
        }
        usort($allergenes, static fn (Allergene $a, Allergene $b): int => strcmp($a->label(), $b->label()));

        return new AllergenesPlat(array_values($allergenes), $inconnus, $averifier);
    }

    /**
     * Union des allergènes des produits dont l’information est exploitable (statut ≠ inconnu).
     *
     * @return array{allergenes: list<Allergene>, inconnu: bool, averifier: bool}
     */
    public function pourIngredient(Ingredient $ingredient): array
    {
        $allergenes = [];
        $connu = false;
        $averifier = false;
        foreach ($ingredient->getProduits() as $produit) {
            if (StatutAllergenes::INCONNU === $produit->statutAllergenes) {
                continue;
            }
            $connu = true;
            $averifier = $averifier || StatutAllergenes::INCOHERENT === $produit->statutAllergenes;
            foreach ($produit->allergenesEnum() as $a) {
                $allergenes[$a->value] = $a;
            }
        }

        return ['allergenes' => array_values($allergenes), 'inconnu' => !$connu, 'averifier' => $averifier];
    }
}
