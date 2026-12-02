<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\EcartInventaire;
use App\Entity\Ingredient;
use App\Entity\LigneCommande;
use App\Entity\MouvementStock;
use App\Entity\Plat;
use App\Entity\ProduitFournisseur;
use App\Entity\Utilisateur;
use App\Enum\MotifPerte;
use App\Enum\StatutLigne;
use App\Enum\TypeMouvement;
use App\Enum\Unite;
use App\Exception\QuantiteInvalideException;
use App\Exception\StockInsuffisantException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Seul point d’écriture des stocks. Chaque opération est transactionnelle, verrouille les
 * ingrédients (PESSIMISTIC_WRITE, dans l’ordre des ids pour éviter les deadlocks) et refuse
 * tout stock négatif. Tout est exprimé en unité de base (g, ml, piece).
 */
final class StockManager
{
    public const EPSILON = 0.0005;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly RecetteService $recettes,
    ) {
    }

    /**
     * Consomme les ingrédients d’une ligne (via recette + préparations de base), fige son coût
     * matière et la passe « en préparation ». Tout ou rien : un seul manque annule toute l’opération.
     */
    public function consommerLigne(LigneCommande $ligne, ?Utilisateur $utilisateur = null): void
    {
        if ($ligne->stockConsomme) {
            return;
        }
        $this->transaction(function () use ($ligne, $utilisateur): void {
            $besoins = $this->recettes->besoins($ligne->plat, (float) $ligne->quantite);

            // Phase 1 : verrou + vérification de tous les ingrédients (aucune modification).
            $verrouilles = [];
            foreach ($besoins as $id => $besoin) {
                $ingredient = $this->verrouiller($besoin['ingredient']);
                if ($ingredient->stockActuel + self::EPSILON < $besoin['quantite']) {
                    throw new StockInsuffisantException($ingredient->nom, $besoin['quantite'], $ingredient->stockActuel, $ingredient->uniteBase);
                }
                $verrouilles[$id] = $ingredient;
            }

            // Phase 2 : décrémentation et journalisation.
            $coutTotal = 0.0;
            foreach ($besoins as $id => $besoin) {
                $ingredient = $verrouilles[$id];
                $coutUnitaire = $ingredient->coutMoyenUnitaire;
                $coutTotal += $besoin['quantite'] * $coutUnitaire;
                $ingredient->stockActuel = $this->normaliser($ingredient->stockActuel - $besoin['quantite']);

                $mvt = new MouvementStock($ingredient, TypeMouvement::CONSOMMATION, -$besoin['quantite'], $ingredient->stockActuel, $coutUnitaire);
                $mvt->ligneCommande = $ligne;
                $mvt->utilisateur = $utilisateur;
                $this->em->persist($mvt);
            }

            $ligne->coutMatiere = round($coutTotal, 4);
            $ligne->stockConsomme = true;
            $ligne->consommeAt = new \DateTimeImmutable();
            $ligne->updatedAt = new \DateTimeImmutable();
            $ligne->statut = StatutLigne::EN_PREPARATION;
            $this->mettreAJourDisponibilites();
        });
    }

    /** Réception d’achat : ajoute au stock et recalcule le coût moyen pondéré. */
    public function enregistrerAchat(ProduitFournisseur $produit, float $nbConditionnements, ?Utilisateur $utilisateur = null): MouvementStock
    {
        if ($nbConditionnements <= 0) {
            throw new QuantiteInvalideException('Le nombre de conditionnements doit être strictement positif.');
        }
        $ingredient = $produit->ingredient;
        $quantite = $produit->conditionnementUnite->versBaseAttendue(
            $produit->conditionnementQuantite * $nbConditionnements,
            $ingredient->uniteBase,
            $produit->designation
        );
        $prixUnitaire = $produit->prixParUniteBase();

        return $this->transaction(function () use ($produit, $ingredient, $quantite, $prixUnitaire, $utilisateur): MouvementStock {
            $this->verrouiller($ingredient);
            $nouveau = $this->normaliser($ingredient->stockActuel + $quantite);
            $ingredient->coutMoyenUnitaire = $nouveau > 0
                ? round(($ingredient->stockActuel * $ingredient->coutMoyenUnitaire + $quantite * $prixUnitaire) / $nouveau, 6)
                : $prixUnitaire;
            $ingredient->stockActuel = $nouveau;

            $mvt = new MouvementStock($ingredient, TypeMouvement::ACHAT, $quantite, $nouveau, $prixUnitaire);
            $mvt->produit = $produit;
            $mvt->utilisateur = $utilisateur;
            $mvt->commentaire = $produit->designation;
            $this->em->persist($mvt);
            $this->mettreAJourDisponibilites();

            return $mvt;
        });
    }

    /** Perte (casse, péremption, erreur en cuisine…) : sortie de stock tracée avec son motif. */
    public function enregistrerPerte(Ingredient $ingredient, float $quantite, Unite $unite, MotifPerte $motif, ?string $commentaire = null, ?Utilisateur $utilisateur = null): MouvementStock
    {
        if ($quantite <= 0) {
            throw new QuantiteInvalideException('La quantité perdue doit être strictement positive.');
        }
        $base = $unite->versBaseAttendue($quantite, $ingredient->uniteBase, $ingredient->nom);

        return $this->transaction(function () use ($ingredient, $base, $motif, $commentaire, $utilisateur): MouvementStock {
            $this->verrouiller($ingredient);
            if ($ingredient->stockActuel + self::EPSILON < $base) {
                throw new StockInsuffisantException($ingredient->nom, $base, $ingredient->stockActuel, $ingredient->uniteBase);
            }
            $ingredient->stockActuel = $this->normaliser($ingredient->stockActuel - $base);

            $mvt = new MouvementStock($ingredient, TypeMouvement::PERTE, -$base, $ingredient->stockActuel, $ingredient->coutMoyenUnitaire);
            $mvt->motif = $motif;
            $mvt->commentaire = $commentaire;
            $mvt->utilisateur = $utilisateur;
            $this->em->persist($mvt);
            $this->mettreAJourDisponibilites();

            return $mvt;
        });
    }

    /**
     * Inventaire physique : aligne le stock sur les quantités comptées et renvoie les écarts.
     *
     * @param list<array{ingredient: Ingredient, quantite: float, unite: Unite}> $comptages
     *
     * @return list<EcartInventaire>
     */
    public function inventaire(array $comptages, ?Utilisateur $utilisateur = null): array
    {
        $prepares = [];
        foreach ($comptages as $c) {
            if ($c['quantite'] < 0) {
                throw new QuantiteInvalideException(sprintf('Quantité comptée négative pour « %s ».', $c['ingredient']->nom));
            }
            $prepares[] = [$c['ingredient'], $c['unite']->versBaseAttendue($c['quantite'], $c['ingredient']->uniteBase, $c['ingredient']->nom)];
        }

        return $this->transaction(function () use ($prepares, $utilisateur): array {
            $ecarts = [];
            foreach ($prepares as [$ingredient, $compte]) {
                $this->verrouiller($ingredient);
                $theorique = $this->normaliser($ingredient->stockActuel);
                $ecart = $this->normaliser($compte - $theorique);
                if (abs($ecart) >= self::EPSILON) {
                    $ingredient->stockActuel = $this->normaliser($compte);
                    $mvt = new MouvementStock($ingredient, TypeMouvement::INVENTAIRE, $ecart, $ingredient->stockActuel, $ingredient->coutMoyenUnitaire);
                    $mvt->commentaire = sprintf('Inventaire : théorique %s, compté %s', $theorique, $compte);
                    $mvt->utilisateur = $utilisateur;
                    $this->em->persist($mvt);
                }
                $ecarts[] = new EcartInventaire($ingredient, $theorique, $compte, $ecart, round($ecart * $ingredient->coutMoyenUnitaire, 2));
            }
            $this->mettreAJourDisponibilites();

            return $ecarts;
        });
    }

    /** Recalcule la disponibilité de tous les plats ; renvoie le nombre de plats modifiés. */
    public function rafraichirDisponibilites(): int
    {
        return $this->transaction(fn (): int => $this->mettreAJourDisponibilites());
    }

    private function mettreAJourDisponibilites(): int
    {
        $modifies = 0;
        foreach ($this->em->getRepository(Plat::class)->findAll() as $plat) {
            $dispo = $this->recettes->estDisponible($plat);
            if ($plat->disponible !== $dispo) {
                $plat->disponible = $dispo;
                ++$modifies;
            }
        }

        return $modifies;
    }

    /** Relit l’ingrédient en base avec un verrou d’écriture (SELECT … FOR UPDATE). */
    private function verrouiller(Ingredient $ingredient): Ingredient
    {
        $this->em->refresh($ingredient, LockMode::PESSIMISTIC_WRITE);

        return $ingredient;
    }

    private function normaliser(float $valeur): float
    {
        $valeur = round($valeur, 3);

        return abs($valeur) < self::EPSILON ? 0.0 : $valeur;
    }

    /**
     * Transaction explicite (plutôt que wrapInTransaction, qui ferme l’EntityManager en cas
     * d’exception : une règle métier refusée ne doit pas casser la requête en cours).
     *
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    private function transaction(callable $operation): mixed
    {
        $connexion = $this->em->getConnection();
        $connexion->beginTransaction();
        try {
            $resultat = $operation();
            $this->em->flush();
            $connexion->commit();

            return $resultat;
        } catch (\Throwable $e) {
            $connexion->rollBack();
            if (!$e instanceof \DomainException) {
                $this->em->clear();
            }
            throw $e;
        }
    }
}
