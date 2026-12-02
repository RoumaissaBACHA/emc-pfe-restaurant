<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Ingredient;
use App\Entity\Plat;
use App\Entity\ProduitFournisseur;
use Doctrine\ORM\EntityManagerInterface;

/** Indicateurs du gérant : marges, meilleures ventes, réapprovisionnement. */
final class DashboardService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecetteService $recettes,
    ) {
    }

    /**
     * Marge théorique (coût courant) et réelle (coût matière FIGÉ sur les lignes servies) par plat, hors TVA.
     *
     * @return list<array<string, mixed>>
     */
    public function margesParPlat(): array
    {
        $ventes = [];
        $rows = $this->em->createQuery(
            'SELECT p.id AS platId, SUM(l.quantite) AS qte, SUM(l.quantite * l.prixUnitaireTtc) AS ca, SUM(l.coutMatiere) AS cout
             FROM App\Entity\LigneCommande l JOIN l.plat p
             WHERE l.stockConsomme = true
             GROUP BY p.id'
        )->getArrayResult();
        foreach ($rows as $r) {
            $ventes[(int) $r['platId']] = ['qte' => (int) $r['qte'], 'ca' => (float) $r['ca'], 'cout' => (float) $r['cout']];
        }

        $lignes = [];
        foreach ($this->em->getRepository(Plat::class)->findBy([], ['nom' => 'ASC']) as $plat) {
            $v = $ventes[$plat->getId()] ?? ['qte' => 0, 'ca' => 0.0, 'cout' => 0.0];
            $cout = $this->recettes->coutMatiere($plat);
            $prixHt = $plat->prixHt();
            $caHt = $v['ca'] / (1 + Plat::TAUX_TVA);
            $lignes[] = [
                'plat' => $plat,
                'prixHt' => $prixHt,
                'coutActuel' => $cout,
                'margeUnitaire' => $prixHt - $cout,
                'tauxMarge' => $prixHt > 0 ? ($prixHt - $cout) / $prixHt : 0.0,
                'quantite' => $v['qte'],
                'caHt' => $caHt,
                'coutReel' => $v['cout'],
                'margeReelle' => $caHt - $v['cout'],
            ];
        }

        return $lignes;
    }

    /** @return list<array<string, mixed>> */
    public function platsLesPlusVendus(int $limite = 10): array
    {
        $lignes = array_values(array_filter($this->margesParPlat(), static fn (array $l): bool => $l['quantite'] > 0));
        usort($lignes, static fn (array $a, array $b): int => $b['quantite'] <=> $a['quantite']);

        return array_slice($lignes, 0, $limite);
    }

    /**
     * Ingrédients sous leur seuil d’alerte, avec le produit le moins cher (par unité de base) à commander.
     *
     * @return list<array<string, mixed>>
     */
    public function suggestionsReapprovisionnement(): array
    {
        $suggestions = [];
        foreach ($this->em->getRepository(Ingredient::class)->findBy([], ['nom' => 'ASC']) as $ingredient) {
            if (!$ingredient->estEnAlerte()) {
                continue;
            }
            $cible = $ingredient->stockCible > $ingredient->seuilAlerte ? $ingredient->stockCible : $ingredient->seuilAlerte * 2;
            $manque = max(0.0, $cible - $ingredient->stockActuel);
            $meilleur = null;
            foreach ($ingredient->getProduits() as $p) {
                /** @var ProduitFournisseur $p */
                if ($p->quantiteBase() <= 0 || $p->conditionnementUnite->base() !== $ingredient->uniteBase) {
                    continue;
                }
                if (null === $meilleur || $p->prixParUniteBase() < $meilleur->prixParUniteBase()) {
                    $meilleur = $p;
                }
            }
            $nombre = null !== $meilleur ? (int) ceil($manque / $meilleur->quantiteBase()) : null;
            $suggestions[] = [
                'ingredient' => $ingredient,
                'manque' => $manque,
                'produit' => $meilleur,
                'nombre' => $nombre,
                'cout' => null !== $meilleur ? $nombre * $meilleur->prixAchat : null,
                'rupture' => $ingredient->stockActuel <= RecetteService::EPSILON,
                'ratio' => $ingredient->stockActuel / $ingredient->seuilAlerte,
            ];
        }
        usort($suggestions, static fn (array $a, array $b): int => $a['ratio'] <=> $b['ratio']);

        return $suggestions;
    }

    /** @return list<Plat> */
    public function platsIndisponibles(): array
    {
        return $this->em->getRepository(Plat::class)->findBy(['actif' => true, 'disponible' => false], ['nom' => 'ASC']);
    }
}
