<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Enum\StatutCommande;
use App\Service\CommandeService;
use App\Service\RecetteService;
use App\Service\StockManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class DatabaseTestCase extends KernelTestCase
{
    use Builders;
    use SchemaTrait;

    protected EntityManagerInterface $em;
    protected RecetteService $recettes;
    protected StockManager $stock;
    protected CommandeService $commandes;

    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->reinitialiserSchema($this->em);
        $this->recettes = new RecetteService();
        $this->stock = new StockManager($this->em, $this->recettes);
        $this->commandes = new CommandeService($this->em, $this->stock, $this->recettes);
    }

    protected function persistAndFlush(object ...$objets): void
    {
        foreach ($objets as $o) {
            $this->em->persist($o);
        }
        $this->em->flush();
    }

    /** Ligne dans une commande déjà envoyée, sans passer par le contrôle de disponibilité. */
    protected function ligneDirecte(Plat $plat, int $quantite = 1): LigneCommande
    {
        $commande = new Commande();
        $commande->numeroTable = 'T1';
        $commande->statut = StatutCommande::ENVOYEE;
        $ligne = new LigneCommande();
        $ligne->plat = $plat;
        $ligne->quantite = $quantite;
        $ligne->prixUnitaireTtc = $plat->prixVente;
        $commande->addLigne($ligne);
        $this->persistAndFlush($commande);

        return $ligne;
    }
}
