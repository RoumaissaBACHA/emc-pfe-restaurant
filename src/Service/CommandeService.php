<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Menu;
use App\Entity\Plat;
use App\Entity\Utilisateur;
use App\Enum\StatutCommande;
use App\Enum\StatutLigne;
use App\Exception\ChoixMenuInvalideException;
use App\Exception\PlatIndisponibleException;
use App\Exception\QuantiteInvalideException;
use App\Exception\TransitionInvalideException;
use Doctrine\ORM\EntityManagerInterface;

/** Cycle de vie des commandes : saisie en salle, envoi en cuisine, statuts des plats. */
final class CommandeService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly StockManager $stock,
        private readonly RecetteService $recettes,
    ) {
    }

    public function ouvrir(string $table, int $couverts, ?Utilisateur $serveur): Commande
    {
        if ('' === trim($table)) {
            throw new QuantiteInvalideException('Le numéro de table est obligatoire.');
        }
        if ($couverts < 1) {
            throw new QuantiteInvalideException('Il faut au moins un couvert.');
        }
        $commande = new Commande();
        $commande->numeroTable = trim($table);
        $commande->couverts = $couverts;
        $commande->serveur = $serveur;
        $this->em->persist($commande);
        $this->em->flush();

        return $commande;
    }

    public function ajouterPlat(Commande $commande, Plat $plat, int $quantite = 1, ?string $commentaire = null): LigneCommande
    {
        $this->verifierModifiable($commande);
        if ($quantite < 1) {
            throw new QuantiteInvalideException('La quantité doit être au moins 1.');
        }
        $this->verifierCommandables([$plat], $quantite);

        $ligne = $this->nouvelleLigne($plat, $quantite, $plat->prixVente, $commentaire);
        $commande->addLigne($ligne);
        $this->em->persist($ligne);
        $this->em->flush();

        return $ligne;
    }

    /**
     * Ajoute un menu : une ligne par étape, le prix du menu étant réparti au prorata du prix carte
     * des plats choisis (la marge reste calculable plat par plat).
     *
     * @param array<int|string, int|string> $choix id d’étape => id de plat
     *
     * @return list<LigneCommande>
     */
    public function ajouterMenu(Commande $commande, Menu $menu, array $choix, ?string $commentaire = null): array
    {
        $this->verifierModifiable($commande);
        if (!$menu->actif) {
            throw new ChoixMenuInvalideException(sprintf('Le menu « %s » n’est plus proposé.', $menu->nom));
        }
        $selection = [];
        foreach ($menu->getEtapes() as $etape) {
            $platId = (int) ($choix[$etape->getId()] ?? 0);
            if (0 === $platId) {
                throw new ChoixMenuInvalideException(sprintf('Aucun choix pour l’étape « %s ».', $etape->nom));
            }
            $plat = null;
            foreach ($etape->getPlats() as $candidat) {
                if ($candidat->getId() === $platId) {
                    $plat = $candidat;
                }
            }
            if (null === $plat) {
                throw new ChoixMenuInvalideException(sprintf('Ce plat n’est pas proposé à l’étape « %s ».', $etape->nom));
            }
            $selection[] = [$etape, $plat];
        }
        if ([] === $selection) {
            throw new ChoixMenuInvalideException('Ce menu ne contient aucune étape.');
        }
        $this->verifierCommandables(array_map(static fn (array $s): Plat => $s[1], $selection));

        $somme = array_sum(array_map(static fn (array $s): float => $s[1]->prixVente, $selection));
        $restant = $menu->prix;
        $lignes = [];
        $dernier = count($selection) - 1;
        foreach ($selection as $i => [$etape, $plat]) {
            $part = $i === $dernier
                ? round($restant, 2)
                : round($somme > 0 ? $menu->prix * $plat->prixVente / $somme : $menu->prix / count($selection), 2);
            $restant -= $part;
            $ligne = $this->nouvelleLigne($plat, 1, $part, $commentaire);
            $ligne->menu = $menu;
            $ligne->menuLibelle = $menu->nom.' — '.$etape->nom;
            $commande->addLigne($ligne);
            $this->em->persist($ligne);
            $lignes[] = $ligne;
        }
        $this->em->flush();

        return $lignes;
    }

    public function envoyerEnCuisine(Commande $commande): void
    {
        $this->verifierModifiable($commande);
        $actives = $commande->getLignes()->filter(static fn (LigneCommande $l): bool => StatutLigne::ANNULEE !== $l->statut);
        if ($actives->isEmpty()) {
            throw new TransitionInvalideException('La commande ne contient aucun plat.');
        }
        $commande->statut = StatutCommande::ENVOYEE;
        $this->em->flush();
    }

    /** Applique une transition de statut ; le passage « en préparation » consomme le stock. */
    public function changerStatut(LigneCommande $ligne, StatutLigne $cible, ?Utilisateur $utilisateur = null): void
    {
        if (!$ligne->statut->peutPasserA($cible)) {
            throw new TransitionInvalideException(sprintf('Passage impossible de « %s » à « %s ».', $ligne->statut->label(), $cible->label()));
        }
        $commande = $ligne->commande;
        if (StatutLigne::EN_PREPARATION === $cible) {
            if (StatutCommande::ENVOYEE !== $commande->statut) {
                throw new TransitionInvalideException('La commande n’a pas été envoyée en cuisine.');
            }
            $this->stock->consommerLigne($ligne, $utilisateur);
        } else {
            $ligne->statut = $cible;
            $ligne->updatedAt = new \DateTimeImmutable();
        }
        $this->cloturerSiTerminee($commande);
        $this->em->flush();
    }

    private function cloturerSiTerminee(Commande $commande): void
    {
        if (StatutCommande::ENVOYEE !== $commande->statut || $commande->getLignes()->isEmpty()) {
            return;
        }
        $servie = false;
        foreach ($commande->getLignes() as $ligne) {
            if (!$ligne->statut->estTerminal()) {
                return;
            }
            $servie = $servie || StatutLigne::SERVIE === $ligne->statut;
        }
        $commande->statut = $servie ? StatutCommande::TERMINEE : StatutCommande::ANNULEE;
        $commande->closedAt = new \DateTimeImmutable();
    }

    private function verifierModifiable(Commande $commande): void
    {
        if ($commande->statut->estCloturee()) {
            throw new TransitionInvalideException('Cette commande est clôturée.');
        }
    }

    /** @param list<Plat> $plats */
    private function verifierCommandables(array $plats, int $portions = 1): void
    {
        foreach ($plats as $plat) {
            if (!$plat->actif) {
                throw new PlatIndisponibleException(sprintf('« %s » n’est plus à la carte.', $plat->nom));
            }
        }
        $manquants = $this->recettes->manquants($plats, $portions);
        if ([] !== $manquants) {
            throw new PlatIndisponibleException('Indisponible, ingrédient(s) manquant(s) : '.implode(', ', $manquants).'.');
        }
    }

    private function nouvelleLigne(Plat $plat, int $quantite, float $prixUnitaire, ?string $commentaire): LigneCommande
    {
        $ligne = new LigneCommande();
        $ligne->plat = $plat;
        $ligne->quantite = $quantite;
        $ligne->prixUnitaireTtc = $prixUnitaire;
        $ligne->commentaire = '' === trim((string) $commentaire) ? null : trim((string) $commentaire);

        return $ligne;
    }
}
