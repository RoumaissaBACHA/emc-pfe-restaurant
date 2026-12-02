<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Menu;
use App\Entity\Plat;
use App\Enum\StatutCommande;
use App\Enum\StatutLigne;
use App\Service\CommandeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/salle', name: 'salle_')]
final class SalleController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        $commandes = $em->createQuery('SELECT c FROM App\Entity\Commande c WHERE c.statut IN (:s) ORDER BY c.createdAt ASC')
            ->setParameter('s', [StatutCommande::OUVERTE->value, StatutCommande::ENVOYEE->value])
            ->getResult();

        return $this->render('salle/index.html.twig', ['commandes' => $commandes]);
    }

    #[Route('/nouvelle', name: 'nouvelle', methods: ['POST'])]
    public function nouvelle(Request $request, CommandeService $service): Response
    {
        $this->verifierCsrf($request, 'salle_nouvelle');
        try {
            $commande = $service->ouvrir((string) $request->request->get('table'), (int) $request->request->get('couverts', 1), $this->getUser());

            return $this->redirectToRoute('salle_commande', ['id' => $commande->getId()]);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('salle_index');
        }
    }

    #[Route('/commandes/{id}', name: 'commande', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function commande(Commande $commande, EntityManagerInterface $em): Response
    {
        $plats = $em->getRepository(Plat::class)->findBy(['actif' => true], ['nom' => 'ASC']);
        usort($plats, static fn (Plat $a, Plat $b): int => [$a->categorie->ordre(), $a->nom] <=> [$b->categorie->ordre(), $b->nom]);

        return $this->render('salle/commande.html.twig', [
            'commande' => $commande,
            'plats' => $plats,
            'menus' => $em->getRepository(Menu::class)->findBy(['actif' => true], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/commandes/{id}/plat', name: 'ajout_plat', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function ajoutPlat(Commande $commande, Request $request, EntityManagerInterface $em, CommandeService $service): Response
    {
        $this->verifierCsrf($request, 'salle_ajout_'.$commande->getId());
        $plat = $em->find(Plat::class, (int) $request->request->get('plat'));

        return $this->executer($commande, 'Plat ajouté.', function () use ($service, $commande, $plat, $request): void {
            if (null === $plat) {
                throw new \DomainException('Choisissez un plat.');
            }
            $service->ajouterPlat($commande, $plat, max(1, (int) $request->request->get('quantite', 1)), (string) $request->request->get('commentaire', ''));
        });
    }

    #[Route('/commandes/{id}/menu', name: 'ajout_menu', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function ajoutMenu(Commande $commande, Request $request, EntityManagerInterface $em, CommandeService $service): Response
    {
        $this->verifierCsrf($request, 'salle_ajout_'.$commande->getId());
        $menu = $em->find(Menu::class, (int) $request->request->get('menu'));

        return $this->executer($commande, 'Menu ajouté.', function () use ($service, $commande, $menu, $request): void {
            if (null === $menu) {
                throw new \DomainException('Menu introuvable.');
            }
            $service->ajouterMenu($commande, $menu, $request->request->all('choix'), (string) $request->request->get('commentaire', ''));
        });
    }

    #[Route('/commandes/{id}/envoyer', name: 'envoyer', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function envoyer(Commande $commande, Request $request, CommandeService $service): Response
    {
        $this->verifierCsrf($request, 'salle_envoyer_'.$commande->getId());

        return $this->executer($commande, 'Commande envoyée en cuisine.', static fn () => $service->envoyerEnCuisine($commande));
    }

    #[Route('/lignes/{id}/statut', name: 'ligne', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function ligne(LigneCommande $ligne, Request $request, CommandeService $service): Response
    {
        $this->verifierCsrf($request, 'ligne_'.$ligne->getId());
        $cible = StatutLigne::tryFrom((string) $request->request->get('statut'));
        if (!in_array($cible, [StatutLigne::SERVIE, StatutLigne::ANNULEE], true)) {
            throw $this->createAccessDeniedException('Statut non autorisé pour le service en salle.');
        }

        return $this->executer($ligne->commande, 'Statut mis à jour.', fn () => $service->changerStatut($ligne, $cible, $this->getUser()));
    }

    private function executer(Commande $commande, string $succes, callable $action): RedirectResponse
    {
        try {
            $action();
            $this->addFlash('success', $succes);
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('salle_commande', ['id' => $commande->getId()]);
    }
}
