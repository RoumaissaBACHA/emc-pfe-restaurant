<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Ingredient;
use App\Entity\MouvementStock;
use App\Enum\MotifPerte;
use App\Enum\StatutLigne;
use App\Enum\TypeMouvement;
use App\Enum\Unite;
use App\Enum\UniteBase;
use App\Exception\QuantiteInvalideException;
use App\Exception\StockInsuffisantException;
use App\Exception\UniteIncompatibleException;
use App\Tests\Support\DatabaseTestCase;

final class StockManagerTest extends DatabaseTestCase
{
    private function stockEnBase(int $id): float
    {
        $this->em->clear();

        return $this->em->find(Ingredient::class, $id)->stockActuel;
    }

    public function testConsommationDecrementeLeStockEtFigeLeCout(): void
    {
        $farine = $this->ingredient('Farine', UniteBase::G, 1000, 0.002);
        $plat = $this->plat('Pain');
        $this->utilise($plat, $farine, 0.2, Unite::KG);
        $this->persistAndFlush($farine, $plat);
        $ligne = $this->ligneDirecte($plat, 2);

        $this->stock->consommerLigne($ligne);

        self::assertEqualsWithDelta(600.0, $farine->stockActuel, 0.001);
        self::assertEqualsWithDelta(0.8, $ligne->coutMatiere, 0.0001);
        self::assertTrue($ligne->stockConsomme);
        self::assertSame(StatutLigne::EN_PREPARATION, $ligne->statut);
        $mvts = $this->em->getRepository(MouvementStock::class)->findAll();
        self::assertCount(1, $mvts);
        self::assertSame(TypeMouvement::CONSOMMATION, $mvts[0]->type);
        self::assertEqualsWithDelta(-400.0, $mvts[0]->quantite, 0.001);
    }

    public function testConsommationViaPreparationDeBase(): void
    {
        $tomate = $this->ingredient('Tomate', UniteBase::G, 5000, 0.01);
        $sauce = $this->preparation('Sauce', 1000);
        $this->composePreparation($sauce, $tomate, 1500, Unite::G);
        $plat = $this->plat('Pâtes');
        $this->utilisePreparation($plat, $sauce, 200, Unite::G);
        $this->persistAndFlush($tomate, $sauce, $plat);

        $this->stock->consommerLigne($this->ligneDirecte($plat));

        self::assertEqualsWithDelta(4700.0, $tomate->stockActuel, 0.001);
    }

    public function testConsommerDeuxFoisNeDecrementePasDeuxFois(): void
    {
        $a = $this->ingredient('A', UniteBase::G, 1000);
        $plat = $this->plat('P');
        $this->utilise($plat, $a, 100, Unite::G);
        $this->persistAndFlush($a, $plat);
        $ligne = $this->ligneDirecte($plat);

        $this->stock->consommerLigne($ligne);
        $this->stock->consommerLigne($ligne);

        self::assertEqualsWithDelta(900.0, $a->stockActuel, 0.001);
    }

    public function testStockInsuffisantRefuseEtRienNEstModifie(): void
    {
        $a = $this->ingredient('A', UniteBase::G, 1000);
        $b = $this->ingredient('B', UniteBase::G, 100);
        $plat = $this->plat('P');
        $this->utilise($plat, $a, 100, Unite::G);
        $this->utilise($plat, $b, 500, Unite::G);
        $this->persistAndFlush($a, $b, $plat);
        $ligne = $this->ligneDirecte($plat);
        [$idA, $idB, $idLigne] = [$a->getId(), $b->getId(), $ligne->getId()];

        try {
            $this->stock->consommerLigne($ligne);
            self::fail('StockInsuffisantException attendue');
        } catch (StockInsuffisantException $e) {
            self::assertStringContainsString('B', $e->getMessage());
        }

        self::assertEqualsWithDelta(1000.0, $this->stockEnBase($idA), 0.001, 'Atomicité : A ne doit pas être décrémenté');
        self::assertEqualsWithDelta(100.0, $this->stockEnBase($idB), 0.001);
        $ligne = $this->em->find(\App\Entity\LigneCommande::class, $idLigne);
        self::assertFalse($ligne->stockConsomme);
        self::assertSame(StatutLigne::EN_ATTENTE, $ligne->statut);
        self::assertCount(0, $this->em->getRepository(MouvementStock::class)->findAll());
    }

    public function testLeStockPeutAtteindreZeroMaisJamaisEtreNegatif(): void
    {
        $a = $this->ingredient('A', UniteBase::G, 200);
        $plat = $this->plat('P');
        $this->utilise($plat, $a, 100, Unite::G);
        $this->persistAndFlush($a, $plat);

        $this->stock->consommerLigne($this->ligneDirecte($plat));
        $this->stock->consommerLigne($this->ligneDirecte($plat));
        self::assertEqualsWithDelta(0.0, $a->stockActuel, 0.0001);

        $this->expectException(StockInsuffisantException::class);
        $this->stock->consommerLigne($this->ligneDirecte($plat));
    }

    public function testPlatDevientIndisponibleQuandUnIngredientManquePuisRedevientDisponible(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 1000, 0.01);
        $plat = $this->plat('Gros plat');
        $this->utilise($plat, $x, 600, Unite::G);
        $produit = $this->produit($x, 1, Unite::KG, 10);
        $this->persistAndFlush($x, $plat, $produit->fournisseur, $produit);
        self::assertTrue($plat->disponible);

        $this->stock->consommerLigne($this->ligneDirecte($plat));
        self::assertFalse($plat->disponible);

        $this->stock->enregistrerAchat($produit, 1);
        self::assertTrue($plat->disponible);
        self::assertEqualsWithDelta(1400.0, $x->stockActuel, 0.001);
    }

    public function testAchatMetAJourLeCoutMoyenPondere(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 1000, 0.01);
        $produit = $this->produit($x, 1, Unite::KG, 14.0);
        $this->persistAndFlush($x, $produit->fournisseur, $produit);

        $mvt = $this->stock->enregistrerAchat($produit, 1);

        self::assertEqualsWithDelta(2000.0, $x->stockActuel, 0.001);
        self::assertEqualsWithDelta(0.012, $x->coutMoyenUnitaire, 0.000001);
        self::assertSame(TypeMouvement::ACHAT, $mvt->type);
    }

    public function testLeCoutFigeNeChangePasQuandLePrixDAchatEvolue(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 1000, 0.01);
        $plat = $this->plat('P');
        $this->utilise($plat, $x, 100, Unite::G);
        $produit = $this->produit($x, 1, Unite::KG, 50.0);
        $this->persistAndFlush($x, $plat, $produit->fournisseur, $produit);
        $ligne = $this->ligneDirecte($plat);
        $this->stock->consommerLigne($ligne);
        $coutFige = $ligne->coutMatiere;

        $this->stock->enregistrerAchat($produit, 5); // prix très supérieur : le CUMP monte

        self::assertGreaterThan(0.01, $x->coutMoyenUnitaire);
        self::assertSame($coutFige, $ligne->coutMatiere);
        self::assertEqualsWithDelta(1.0, $coutFige, 0.0001);
    }

    public function testAchatAvecUniteIncompatibleRefuse(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 0);
        $produit = $this->produit($x, 1, Unite::L, 10);
        $this->persistAndFlush($x, $produit->fournisseur, $produit);

        $this->expectException(UniteIncompatibleException::class);
        $this->stock->enregistrerAchat($produit, 1);
    }

    public function testPerteEnregistreeAvecMotif(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 500, 0.02);
        $this->persistAndFlush($x);

        $mvt = $this->stock->enregistrerPerte($x, 0.2, Unite::KG, MotifPerte::CASSE, 'Sac renversé');

        self::assertEqualsWithDelta(300.0, $x->stockActuel, 0.001);
        self::assertSame(TypeMouvement::PERTE, $mvt->type);
        self::assertSame(MotifPerte::CASSE, $mvt->motif);
        self::assertEqualsWithDelta(-200.0, $mvt->quantite, 0.001);
        self::assertEqualsWithDelta(0.02, $mvt->coutUnitaire, 0.00001);
    }

    public function testPerteSuperieureAuStockRefusee(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 100);
        $this->persistAndFlush($x);
        $id = $x->getId();

        try {
            $this->stock->enregistrerPerte($x, 150, Unite::G, MotifPerte::PEREMPTION);
            self::fail('StockInsuffisantException attendue');
        } catch (StockInsuffisantException) {
        }
        self::assertEqualsWithDelta(100.0, $this->stockEnBase($id), 0.001);
    }

    public function testPerteInvalide(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 100);
        $this->persistAndFlush($x);

        $this->expectException(QuantiteInvalideException::class);
        $this->stock->enregistrerPerte($x, -5, Unite::G, MotifPerte::AUTRE);
    }

    public function testPerteAvecUniteIncompatible(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 100);
        $this->persistAndFlush($x);

        $this->expectException(UniteIncompatibleException::class);
        $this->stock->enregistrerPerte($x, 1, Unite::L, MotifPerte::AUTRE);
    }

    public function testInventaireCalculeLesEcartsEtAligneLeStock(): void
    {
        $a = $this->ingredient('A', UniteBase::G, 1000, 0.01);
        $b = $this->ingredient('B', UniteBase::ML, 500, 0.02);
        $c = $this->ingredient('C', UniteBase::PIECE, 10, 1.0);
        $this->persistAndFlush($a, $b, $c);

        $ecarts = $this->stock->inventaire([
            ['ingredient' => $a, 'quantite' => 0.95, 'unite' => Unite::KG],
            ['ingredient' => $b, 'quantite' => 0.6, 'unite' => Unite::L],
            ['ingredient' => $c, 'quantite' => 10, 'unite' => Unite::PIECE],
        ]);

        self::assertCount(3, $ecarts);
        self::assertEqualsWithDelta(-50.0, $ecarts[0]->ecart, 0.001);
        self::assertEqualsWithDelta(-0.5, $ecarts[0]->valeur, 0.001);
        self::assertEqualsWithDelta(100.0, $ecarts[1]->ecart, 0.001);
        self::assertEqualsWithDelta(0.0, $ecarts[2]->ecart, 0.001);
        self::assertEqualsWithDelta(950.0, $a->stockActuel, 0.001);
        self::assertEqualsWithDelta(600.0, $b->stockActuel, 0.001);
        $mvts = $this->em->getRepository(MouvementStock::class)->findBy(['type' => TypeMouvement::INVENTAIRE]);
        self::assertCount(2, $mvts, 'Aucun mouvement pour un écart nul');
    }

    public function testInventaireRefuseUneQuantiteNegative(): void
    {
        $a = $this->ingredient('A', UniteBase::G, 100);
        $this->persistAndFlush($a);

        $this->expectException(QuantiteInvalideException::class);
        $this->stock->inventaire([['ingredient' => $a, 'quantite' => -1, 'unite' => Unite::G]]);
    }
}
