<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\Allergene;
use App\Enum\StatutAllergenes;
use App\Enum\Unite;
use App\Service\AllergeneResolver;
use App\Tests\Support\Builders;
use PHPUnit\Framework\TestCase;

final class AllergeneResolverTest extends TestCase
{
    use Builders;

    public function testUnionDirectEtViaPreparation(): void
    {
        $lait = $this->ingredient('Lait');
        $this->lier($lait, [Allergene::LAIT], StatutAllergenes::CONFIRME);
        $farine = $this->ingredient('Farine');
        $this->lier($farine, [Allergene::GLUTEN], StatutAllergenes::MANUEL);
        $prep = $this->preparation('Pâte', 1000);
        $this->composePreparation($prep, $farine, 500, Unite::G);
        $plat = $this->plat('Gratin');
        $this->utilise($plat, $lait, 100, Unite::G);
        $this->utilisePreparation($plat, $prep, 100, Unite::G);

        $r = (new AllergeneResolver())->pourPlat($plat);

        self::assertEqualsCanonicalizing([Allergene::LAIT, Allergene::GLUTEN], $r->allergenes);
        self::assertTrue($r->estComplet());
    }

    public function testInformationAbsenteJamaisPresenteCommeSansAllergene(): void
    {
        $sauce = $this->ingredient('Sauce mystère');
        $this->lier($sauce, [], StatutAllergenes::INCONNU);
        $sel = $this->ingredient('Sel sans produit');
        $plat = $this->plat('Plat');
        $this->utilise($plat, $sauce, 10, Unite::G);
        $this->utilise($plat, $sel, 1, Unite::G);

        $r = (new AllergeneResolver())->pourPlat($plat);

        self::assertFalse($r->estComplet());
        self::assertEqualsCanonicalizing(['Sauce mystère', 'Sel sans produit'], $r->ingredientsInconnus);
    }

    public function testInformationIncoherenteSignaleeEtAllergenesRetenus(): void
    {
        $choco = $this->ingredient('Chocolat');
        $this->lier($choco, [Allergene::SOJA, Allergene::LAIT], StatutAllergenes::INCOHERENT);
        $plat = $this->plat('Fondant');
        $this->utilise($plat, $choco, 80, Unite::G);

        $r = (new AllergeneResolver())->pourPlat($plat);

        self::assertFalse($r->estComplet());
        self::assertSame(['Chocolat'], $r->ingredientsAVerifier);
        self::assertContains(Allergene::LAIT, $r->allergenes);
    }

    /** @param list<Allergene> $allergenes */
    private function lier(\App\Entity\Ingredient $ingredient, array $allergenes, StatutAllergenes $statut): void
    {
        $p = $this->produit($ingredient, 1, Unite::KG, 10);
        $p->definirAllergenes($allergenes);
        $p->statutAllergenes = $statut;
        $ingredient->getProduits()->add($p);
    }
}
