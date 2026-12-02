<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:demo:init', description: 'Charge les données de démonstration si la base est vide.')]
final class InitDemoCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->em->getRepository(Utilisateur::class)->count([]) > 0) {
            $io->note('Base déjà initialisée : fixtures ignorées.');

            return Command::SUCCESS;
        }
        $commande = $this->getApplication()->find('doctrine:fixtures:load');
        $arguments = new ArrayInput(['--append' => true, '--no-interaction' => true]);
        $arguments->setInteractive(false);

        return $commande->run($arguments, $output);
    }
}
