<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\Unite;
use App\Enum\UniteBase;
use App\Exception\UniteIncompatibleException;
use App\Service\RecetteService;
use App\Tests\Support\Builders;
use PHPUnit\Framework\TestCase;

final class RecetteServiceTest extends TestCase
{
    use Builders;

    public function testBesoinsDirectsConvertisEnUniteDeBase(): void
    {
        $farine = $this->ingredient('Farine', UniteBase::G, 5000);
        $plat = $this->plat('Pain');
        $this->utilise($plat, $farine, 0.2, Unite::KG);

        $besoins = (new RecetteService())->besoins($plat, 3);

        self::assertCount(1, $besoins);
        self::assertEqualsWithDelta(600.0, array_values($besoins)[0]['quantite'], 0.001);
    }

    public function testPreparationDeBaseProportionnelleAuRendement(): void
    {
        $tomate = $this->ingredient('Tomate', UniteBase::G, 10000);
        $huile = $this->ingredient('Huile', UniteBase::ML, 1000);
        $sauce = $this->preparation('Sauce', 2000, UniteBase::G);
        $this->composePreparation($sauce, $tomate, 2500, Unite::G);
        $this->composePreparation($sauce, $huile, 60, Unite::ML);
        $plat = $this->plat('P?tes');
        $this->utilisePreparation($plat, $sauce, 200, Unite::G);

        $besoins = (new RecetteService())->besoins($plat);
        $parNom = [];
        foreach ($besoins as $item) {
            $parNom[$item['ingredient']->nom] = $item['quantite'];
        }

        self::assertEqualsWithDelta(250.0, $parNom['Tomate'], 0.001);
        self::assertEqualsWithDelta(6.0, $parNom['Huile'], 0.001);
    }

    public function testIngredientPresentEnDirectEtViaPreparationEstCumule(): void
    {
        $sel = $this->ingredient('Sel', UniteBase::G, 1000);
        $prep = $this->preparation('Fond', 1000, UniteBase::G);
        $this->composePreparation($prep, $sel, 10, Unite::G);
        $plat = $this->plat('Soupe');
        $this->utilise($plat, $sel, 5, Unite::G);
        $this->utilisePreparation($plat, $prep, 500, Unite::G);

        $besoins = array_values((new RecetteService())->besoins($plat));

        self::assertCount(1, $besoins);
        self::assertEqualsWithDelta(10.0, $besoins[0]['quantite'], 0.001);
    }

    public function testUniteIncompatibleDansUneRecetteEstRefusee(): void
    {
        $farine = $this->ingredient('Farine', UniteBase::G, 1000);
        $plat = $this->plat('Erreur');
        $this->utilise($plat, $farine, 1, Unite::L);

        $this->expectException(UniteIncompatibleException::class);
        (new RecetteService())->besoins($plat);
    }

    public function testCoutMatiereEtManquants(): void
    {
        $a = $this->ingredient('A', UniteBase::G, 100, 0.01);
        $b = $this->ingredient('B', UniteBase::G, 10, 0.5);
        $plat = $this->plat('Mix');
        $this->utilise($plat, $a, 50, Unite::G);
        $this->utilise($plat, $b, 20, Unite::G);
        $service = new RecetteService();

        self::assertEqualsWithDelta(10.5, $service->coutMatiere($plat), 0.0001);
        self::assertFalse($service->estDisponible($plat));
        self::assertCount(1, $service->manquants([$plat]));
        $b->stockActuel = 20;
        self::assertTrue($service->estDisponible($plat));
        self::assertFalse($service->estDisponible($plat, 2));
    }
}
