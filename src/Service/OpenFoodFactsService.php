<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\OffResultat;
use App\Entity\ProduitFournisseur;
use App\Enum\Allergene;
use App\Enum\StatutAllergenes;
use App\Enum\StatutOff;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Client Open Food Facts (API v2, gratuite, sans clé) : allergènes par code-barres.
 * Les allergènes sont mis en cache sur ProduitFournisseur : l’appli reste utilisable hors-ligne.
 */
final class OpenFoodFactsService
{
    private const URL = 'https://world.openfoodfacts.org/api/v2/product/%s.json';

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly string $userAgent = 'RestaurantEMC-PFE/1.0',
    ) {
    }

    public function rechercher(string $ean): OffResultat
    {
        $ean = (string) preg_replace('/\s+/', '', $ean);
        if (!Ean::estValide($ean)) {
            return new OffResultat(StatutOff::EAN_INVALIDE, message: 'Code-barres invalide (8, 12, 13 ou 14 chiffres avec clé de contrôle correcte).');
        }

        try {
            $reponse = $this->client->request('GET', sprintf(self::URL, $ean), [
                'query' => ['fields' => 'code,product_name,allergens_tags,ingredients_text,ingredients_text_fr'],
                'headers' => ['User-Agent' => $this->userAgent, 'Accept' => 'application/json'],
                'timeout' => 5,
                'max_duration' => 10,
            ]);
            $code = $reponse->getStatusCode();
            if (404 === $code) {
                return new OffResultat(StatutOff::INTROUVABLE, message: 'Produit absent d’Open Food Facts.');
            }
            if (200 !== $code) {
                return new OffResultat(StatutOff::ERREUR_API, message: sprintf('Open Food Facts a répondu HTTP %d.', $code));
            }
            $donnees = $reponse->toArray(false);
        } catch (ExceptionInterface) {
            return new OffResultat(StatutOff::ERREUR_API, message: 'Open Food Facts injoignable ou réponse illisible.');
        }

        if (1 !== (int) ($donnees['status'] ?? 0) || !is_array($donnees['product'] ?? null)) {
            return new OffResultat(StatutOff::INTROUVABLE, message: 'Produit absent d’Open Food Facts.');
        }
        $produit = $donnees['product'];
        $nom = isset($produit['product_name']) && '' !== trim((string) $produit['product_name']) ? trim((string) $produit['product_name']) : null;

        $declares = [];
        foreach (is_array($produit['allergens_tags'] ?? null) ? $produit['allergens_tags'] : [] as $tag) {
            $a = Allergene::depuisTag((string) $tag);
            if (null !== $a) {
                $declares[$a->value] = $a;
            }
        }
        $texte = trim((string) ($produit['ingredients_text_fr'] ?? ''));
        if ('' === $texte) {
            $texte = trim((string) ($produit['ingredients_text'] ?? ''));
        }
        $informationAbsente = [] === $declares && '' === $texte && [] === ($produit['allergens_tags'] ?? []);

        // Cohérence : le texte évoque un allergène non déclaré => on retient l’union (précaution).
        $incoherences = [];
        if ('' !== $texte) {
            foreach (Allergene::cases() as $a) {
                if (!isset($declares[$a->value]) && $a->mentionneDans($texte)) {
                    $incoherences[] = sprintf('Le texte des ingrédients évoque « %s » sans que ce soit déclaré comme allergène.', $a->label());
                    $declares[$a->value] = $a;
                }
            }
        }

        return new OffResultat(StatutOff::TROUVE, $nom, array_values($declares), $incoherences, $informationAbsente);
    }

    /**
     * Interroge OFF et met à jour le cache du produit (sans flush). Une saisie manuelle est conservée
     * sauf si $ecraserManuel. En cas d’erreur/produit inconnu, le cache existant n’est jamais effacé.
     */
    public function synchroniser(ProduitFournisseur $produit, bool $ecraserManuel = false): OffResultat
    {
        if (null === $produit->codeBarres || '' === $produit->codeBarres) {
            return new OffResultat(StatutOff::EAN_INVALIDE, message: 'Aucun code-barres renseigné.');
        }
        $resultat = $this->rechercher($produit->codeBarres);
        if (StatutOff::TROUVE !== $resultat->statut) {
            $produit->offMessage = $resultat->message;

            return $resultat;
        }

        $produit->offNom = $resultat->nom;
        $manuelConserve = StatutAllergenes::MANUEL === $produit->statutAllergenes && !$ecraserManuel;
        if ($manuelConserve) {
            $produit->offMessage = 'Saisie manuelle conservée (Open Food Facts a répondu).';

            return $resultat;
        }

        $maintenant = new \DateTimeImmutable();
        if ($resultat->informationAbsente) {
            $produit->definirAllergenes([]);
            $produit->statutAllergenes = StatutAllergenes::INCONNU;
            $produit->sourceAllergenes = 'off';
            $produit->offMessage = 'Fiche Open Food Facts sans information allergène.';
        } else {
            $produit->definirAllergenes($resultat->allergenes);
            $produit->statutAllergenes = [] === $resultat->incoherences ? StatutAllergenes::CONFIRME : StatutAllergenes::INCOHERENT;
            $produit->sourceAllergenes = 'off';
            $produit->offMessage = [] === $resultat->incoherences ? null : implode(' ', $resultat->incoherences);
        }
        $produit->allergenesMajAt = $maintenant;

        return $resultat;
    }

    /**
     * Saisie manuelle (prioritaire). Une liste vide signifie « aucun allergène », confirmé par le gérant.
     *
     * @param list<Allergene> $allergenes
     */
    public function saisirManuellement(ProduitFournisseur $produit, array $allergenes): void
    {
        $produit->definirAllergenes($allergenes);
        $produit->statutAllergenes = StatutAllergenes::MANUEL;
        $produit->sourceAllergenes = 'manuel';
        $produit->allergenesMajAt = new \DateTimeImmutable();
        $produit->offMessage = null;
    }
}
