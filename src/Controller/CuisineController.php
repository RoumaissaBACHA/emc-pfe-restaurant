<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\LigneCommande;
use App\Enum\StatutCommande;
use App\Enum\StatutLigne;
use App\Service\CommandeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/cuisine', name: 'cuisine_')]
final class CuisineController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $lignes = $em->createQuery(
            'SELECT l, c, p FROM App\Entity\LigneCommande l JOIN l.commande c JOIN l.plat p
             WHERE c.statut = :envoyee AND l.statut IN (:statuts)
             ORDER BY c.createdAt ASC, l.id ASC'
        )
            ->setParameter('envoyee', StatutCommande::ENVOYEE->value)
            ->setParameter('statuts', [StatutLigne::EN_ATTENTE->value, StatutLigne::EN_PREPARATION->value, StatutLigne::PRETE->value])
            ->getResult();

        $colonnes = ['en_attente' => [], 'en_preparation' => [], 'prete' => []];
        foreach ($lignes as $ligne) {
            $colonnes[$ligne->statut->value][] = $ligne;
        }

        return $this->render('cuisine/index.html.twig', ['colonnes' => $colonnes]);
    }

    #[Route('/lignes/{id}/statut', name: 'statut', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function statut(LigneCommande $ligne, Request $request, CommandeService $service): Response
    {
        $this->verifierCsrf($request, 'ligne_'.$ligne->getId());
        $cible = StatutLigne::tryFrom((string) $request->request->get('statut'));
        if (!in_array($cible, [StatutLigne::EN_PREPARATION, StatutLigne::PRETE, StatutLigne::ANNULEE], true)) {
            throw $this->createAccessDeniedException('Statut non autorisé pour la cuisine.');
        }
        try {
            $service->changerStatut($ligne, $cible, $this->getUser());
            $this->addFlash('success', sprintf('« %s » : %s.', $ligne->plat->nom, $cible->label()));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('cuisine_index');
    }
}
