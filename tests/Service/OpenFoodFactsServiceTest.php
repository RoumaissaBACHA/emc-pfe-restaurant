<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\Allergene;
use App\Enum\StatutAllergenes;
use App\Enum\StatutOff;
use App\Enum\Unite;
use App\Service\Ean;
use App\Service\OpenFoodFactsService;
use App\Tests\Support\Builders;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenFoodFactsServiceTest extends TestCase
{
    use Builders;

    private const EAN = '3017620422003';

    private function service(callable|array|MockResponse $reponse, int &$appels = 0): OpenFoodFactsService
    {
        $factory = is_callable($reponse) ? $reponse : static fn () => $reponse;

        return new OpenFoodFactsService(new MockHttpClient(static function (...$args) use ($factory, &$appels) {
            ++$appels;

            return $factory(...$args);
        }), 'Tests/1.0');
    }

    private static function json(array $data, int $code = 200): MockResponse
    {
        return new MockResponse(json_encode($data, JSON_THROW_ON_ERROR), ['http_code' => $code]);
    }

    public function testEanValide(): void
    {
        self::assertTrue(Ean::estValide(self::EAN));
        self::assertFalse(Ean::estValide('3017620422004'));
        self::assertFalse(Ean::estValide('abc'));
    }

    public function testProduitTrouveAvecAllergenes(): void
    {
        $service = $this->service(self::json(['status' => 1, 'product' => ['product_name' => 'Pâte à tartiner', 'allergens_tags' => ['en:milk', 'en:nuts', 'fr:inconnu'], 'ingredients_text' => 'Sucre, noisettes, lait écrémé']]));

        $r = $service->rechercher(self::EAN);

        self::assertSame(StatutOff::TROUVE, $r->statut);
        self::assertSame('Pâte à tartiner', $r->nom);
        self::assertEqualsCanonicalizing([Allergene::LAIT, Allergene::FRUITS_A_COQUE], $r->allergenes);
        self::assertSame([], $r->incoherences);
    }

    public function testIncoherenceTexteContreTags(): void
    {
        $service = $this->service(self::json(['status' => 1, 'product' => ['allergens_tags' => [], 'ingredients_text_fr' => 'Farine de blé, lait, sel']]));

        $r = $service->rechercher(self::EAN);

        self::assertNotEmpty($r->incoherences);
        self::assertContains(Allergene::GLUTEN, $r->allergenes);
        self::assertContains(Allergene::LAIT, $r->allergenes);
    }

    public function testProduitIntrouvableEtErreursApi(): void
    {
        self::assertSame(StatutOff::INTROUVABLE, $this->service(self::json(['status' => 0], 404))->rechercher(self::EAN)->statut);
        self::assertSame(StatutOff::INTROUVABLE, $this->service(self::json(['status' => 0]))->rechercher(self::EAN)->statut);
        self::assertSame(StatutOff::ERREUR_API, $this->service(new MockResponse('', ['http_code' => 503]))->rechercher(self::EAN)->statut);
        self::assertSame(StatutOff::ERREUR_API, $this->service(new MockResponse('pas du json'))->rechercher(self::EAN)->statut);
        self::assertSame(StatutOff::ERREUR_API, $this->service(static function (): never {
            throw new TransportException('timeout');
        })->rechercher(self::EAN)->statut);
    }

    public function testEanInvalideNAppellePasLApi(): void
    {
        $appels = 0;
        $r = $this->service(self::json([]), $appels)->rechercher('1234567890123');

        self::assertSame(StatutOff::EAN_INVALIDE, $r->statut);
        self::assertSame(0, $appels);
    }

    public function testSynchronisationMetAJourLeCache(): void
    {
        $produit = $this->produit($this->ingredient('Lait'), 1, Unite::L, 9);
        $produit->codeBarres = self::EAN;
        $service = $this->service(self::json(['status' => 1, 'product' => ['product_name' => 'Lait', 'allergens_tags' => ['en:milk']]]));

        $service->synchroniser($produit);

        self::assertSame(StatutAllergenes::CONFIRME, $produit->statutAllergenes);
        self::assertSame(['milk'], $produit->allergenes);
        self::assertSame('off', $produit->sourceAllergenes);
        self::assertNotNull($produit->allergenesMajAt);
    }

    public function testErreurApiConserveLeCacheExistant(): void
    {
        $produit = $this->produit($this->ingredient('Lait'), 1, Unite::L, 9);
        $produit->codeBarres = self::EAN;
        $produit->definirAllergenes([Allergene::LAIT]);
        $produit->statutAllergenes = StatutAllergenes::CONFIRME;

        $this->service(new MockResponse('', ['http_code' => 500]))->synchroniser($produit);

        self::assertSame(['milk'], $produit->allergenes);
        self::assertSame(StatutAllergenes::CONFIRME, $produit->statutAllergenes);
        self::assertNotNull($produit->offMessage);
    }

    public function testSaisieManuellePrioritaireSurOpenFoodFacts(): void
    {
        $produit = $this->produit($this->ingredient('Biscuit'), 1, Unite::KG, 30);
        $produit->codeBarres = self::EAN;
        $service = $this->service(self::json(['status' => 1, 'product' => ['allergens_tags' => ['en:gluten']]]));
        $service->saisirManuellement($produit, [Allergene::OEUFS]);

        $service->synchroniser($produit);
        self::assertSame(StatutAllergenes::MANUEL, $produit->statutAllergenes);
        self::assertSame(['eggs'], $produit->allergenes);

        $service->synchroniser($produit, true);
        self::assertSame(StatutAllergenes::CONFIRME, $produit->statutAllergenes);
        self::assertSame(['gluten'], $produit->allergenes);
    }

    public function testFicheSansInformationAllergeneDonneStatutInconnu(): void
    {
        $produit = $this->produit($this->ingredient('Sauce'), 1, Unite::L, 40);
        $produit->codeBarres = self::EAN;

        $this->service(self::json(['status' => 1, 'product' => ['product_name' => 'Sauce']]))->synchroniser($produit);

        self::assertSame(StatutAllergenes::INCONNU, $produit->statutAllergenes);
        self::assertSame([], $produit->allergenes);
    }
}
