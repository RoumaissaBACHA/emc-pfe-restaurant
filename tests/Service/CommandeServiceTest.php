<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Menu;
use App\Entity\MenuEtape;
use App\Enum\CategoriePlat;
use App\Enum\StatutCommande;
use App\Enum\StatutLigne;
use App\Enum\Unite;
use App\Enum\UniteBase;
use App\Exception\ChoixMenuInvalideException;
use App\Exception\PlatIndisponibleException;
use App\Exception\StockInsuffisantException;
use App\Exception\TransitionInvalideException;
use App\Tests\Support\DatabaseTestCase;

final class CommandeServiceTest extends DatabaseTestCase
{
    public function testPlatIndisponibleRefuseALaCommande(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 50);
        $plat = $this->plat('Plat');
        $this->utilise($plat, $x, 100, Unite::G);
        $this->persistAndFlush($x, $plat);
        $commande = $this->commandes->ouvrir('T1', 2, null);

        $this->expectException(PlatIndisponibleException::class);
        $this->commandes->ajouterPlat($commande, $plat);
    }

    public function testPlatRetireDeLaCarteRefuse(): void
    {
        $plat = $this->plat('Plat');
        $plat->actif = false;
        $this->persistAndFlush($plat);
        $commande = $this->commandes->ouvrir('T1', 2, null);

        $this->expectException(PlatIndisponibleException::class);
        $this->commandes->ajouterPlat($commande, $plat);
    }

    public function testCycleCompletEtClotureAutomatique(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 1000, 0.01);
        $plat = $this->plat('Plat', 80);
        $this->utilise($plat, $x, 100, Unite::G);
        $this->persistAndFlush($x, $plat);
        $commande = $this->commandes->ouvrir('T5', 2, null);
        $ligne = $this->commandes->ajouterPlat($commande, $plat, 2, 'sans sel');
        $this->commandes->envoyerEnCuisine($commande);

        $this->commandes->changerStatut($ligne, StatutLigne::EN_PREPARATION);
        self::assertEqualsWithDelta(800.0, $x->stockActuel, 0.001);
        $this->commandes->changerStatut($ligne, StatutLigne::PRETE);
        self::assertSame(StatutCommande::ENVOYEE, $commande->statut);
        $this->commandes->changerStatut($ligne, StatutLigne::SERVIE);

        self::assertSame(StatutCommande::TERMINEE, $commande->statut);
        self::assertNotNull($commande->closedAt);
        self::assertEqualsWithDelta(160.0, $commande->totalTtc(), 0.001);
        self::assertEqualsWithDelta(2.0, $ligne->coutMatiere, 0.0001);
    }

    public function testTransitionInterdite(): void
    {
        $plat = $this->plat('Plat');
        $this->persistAndFlush($plat);
        $commande = $this->commandes->ouvrir('T1', 1, null);
        $ligne = $this->commandes->ajouterPlat($commande, $plat);
        $this->commandes->envoyerEnCuisine($commande);

        $this->expectException(TransitionInvalideException::class);
        $this->commandes->changerStatut($ligne, StatutLigne::SERVIE);
    }

    public function testLancerUneLigneAvantEnvoiEnCuisineRefuse(): void
    {
        $plat = $this->plat('Plat');
        $this->persistAndFlush($plat);
        $commande = $this->commandes->ouvrir('T1', 1, null);
        $ligne = $this->commandes->ajouterPlat($commande, $plat);

        $this->expectException(TransitionInvalideException::class);
        $this->commandes->changerStatut($ligne, StatutLigne::EN_PREPARATION);
    }

    public function testStockInsuffisantAuLancementLaisseLaLigneEnAttente(): void
    {
        $x = $this->ingredient('X', UniteBase::G, 150);
        $plat = $this->plat('Plat');
        $this->utilise($plat, $x, 100, Unite::G);
        $this->persistAndFlush($x, $plat);
        $c1 = $this->commandes->ouvrir('T1', 1, null);
        $c2 = $this->commandes->ouvrir('T2', 1, null);
        $l1 = $this->commandes->ajouterPlat($c1, $plat);
        $l2 = $this->commandes->ajouterPlat($c2, $plat); // le stock n’est pas réservé à la commande
        $this->commandes->envoyerEnCuisine($c1);
        $this->commandes->envoyerEnCuisine($c2);
        $this->commandes->changerStatut($l1, StatutLigne::EN_PREPARATION);

        try {
            $this->commandes->changerStatut($l2, StatutLigne::EN_PREPARATION);
            self::fail('StockInsuffisantException attendue');
        } catch (StockInsuffisantException) {
        }
        self::assertSame(StatutLigne::EN_ATTENTE, $l2->statut);
        self::assertEqualsWithDelta(50.0, $x->stockActuel, 0.001);
    }

    private function menu(): array
    {
        $x = $this->ingredient('X', UniteBase::G, 10000, 0.01);
        $entree = $this->plat('Entrée', 40);
        $entree->categorie = CategoriePlat::ENTREE;
        $plat = $this->plat('Plat', 60);
        $this->utilise($entree, $x, 50, Unite::G);
        $this->utilise($plat, $x, 100, Unite::G);
        $menu = new Menu();
        $menu->nom = 'Menu test';
        $menu->prix = 90.0;
        $e1 = new MenuEtape();
        $e1->nom = 'Entrée';
        $e1->ordre = 1;
        $e1->addPlat($entree);
        $e2 = new MenuEtape();
        $e2->nom = 'Plat';
        $e2->ordre = 2;
        $e2->addPlat($plat);
        $menu->addEtape($e1);
        $menu->addEtape($e2);
        $this->persistAndFlush($x, $entree, $plat, $menu);

        return [$menu, $e1, $e2, $entree, $plat];
    }

    public function testMenuAuChoixCreeUneLignePareEtapeEtRepartitLePrix(): void
    {
        [$menu, $e1, $e2, $entree, $plat] = $this->menu();
        $commande = $this->commandes->ouvrir('T1', 1, null);

        $lignes = $this->commandes->ajouterMenu($commande, $menu, [$e1->getId() => $entree->getId(), $e2->getId() => $plat->getId()]);

        self::assertCount(2, $lignes);
        self::assertEqualsWithDelta(90.0, $lignes[0]->prixUnitaireTtc + $lignes[1]->prixUnitaireTtc, 0.001);
        self::assertEqualsWithDelta(36.0, $lignes[0]->prixUnitaireTtc, 0.001);
        self::assertSame($menu, $lignes[0]->menu);
        self::assertStringContainsString('Menu test', (string) $lignes[0]->menuLibelle);
    }

    public function testMenuChoixManquantOuHorsEtapeRefuse(): void
    {
        [$menu, $e1, $e2, $entree, $plat] = $this->menu();
        $commande = $this->commandes->ouvrir('T1', 1, null);

        try {
            $this->commandes->ajouterMenu($commande, $menu, [$e1->getId() => $entree->getId()]);
            self::fail('Choix manquant non détecté');
        } catch (ChoixMenuInvalideException) {
        }
        $this->expectException(ChoixMenuInvalideException::class);
        $this->commandes->ajouterMenu($commande, $menu, [$e1->getId() => $plat->getId(), $e2->getId() => $plat->getId()]);
    }
}
