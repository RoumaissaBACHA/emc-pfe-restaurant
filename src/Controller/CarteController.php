<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\Plat;
use App\Service\AllergeneResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Carte publique avec allergènes de chaque plat. */
final class CarteController extends AppController
{
    #[Route('/carte', name: 'app_carte')]
    public function index(EntityManagerInterface $em, AllergeneResolver $resolver): Response
    {
        $plats = $em->getRepository(Plat::class)->findBy(['actif' => true], ['nom' => 'ASC']);
        $groupes = [];
        foreach ($plats as $plat) {
            $groupes[$plat->categorie->ordre()]['categorie'] = $plat->categorie;
            $groupes[$plat->categorie->ordre()]['plats'][] = ['plat' => $plat, 'allergenes' => $resolver->pourPlat($plat)];
        }
        ksort($groupes);

        return $this->render('carte/index.html.twig', [
            'groupes' => $groupes,
            'menus' => $em->getRepository(Menu::class)->findBy(['actif' => true], ['nom' => 'ASC']),
        ]);
    }
}
