<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\ProduitFournisseur;
use App\Service\OpenFoodFactsService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:allergenes:sync', description: 'Synchronise les allergènes des produits ayant un code-barres (Open Food Facts).')]
final class SyncAllergenesCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly OpenFoodFactsService $off)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('forcer', null, InputOption::VALUE_NONE, 'Écrase aussi les saisies manuelles');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $lignes = [];
        foreach ($this->em->getRepository(ProduitFournisseur::class)->findAll() as $produit) {
            if (null === $produit->codeBarres || '' === $produit->codeBarres) {
                continue;
            }
            $resultat = $this->off->synchroniser($produit, (bool) $input->getOption('forcer'));
            $lignes[] = [$produit->designation, $produit->codeBarres, $resultat->statut->value, $produit->statutAllergenes->value];
            usleep(700000); // courtoisie envers l’API publique
        }
        $this->em->flush();
        $io->table(['Produit', 'EAN', 'Résultat OFF', 'Statut allergènes'], $lignes);

        return Command::SUCCESS;
    }
}
