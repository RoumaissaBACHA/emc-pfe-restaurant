<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\MenuEtape;
use App\Form\MenuEtapeType;
use App\Form\MenuType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/gerant/menus', name: 'menu_')]
final class MenuController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('menu/index.html.twig', [
            'menus' => $em->getRepository(Menu::class)->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $menu = new Menu();
        $form = $this->createForm(MenuType::class, $menu)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($menu);
            $em->flush();
            $this->addFlash('success', 'Menu créé : ajoutez ses étapes.');

            return $this->redirectToRoute('menu_show', ['id' => $menu->getId()]);
        }

        return $this->formulaire('Nouveau menu', $form, 'menu_index');
    }

    #[Route('/{id}', name: 'show', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function show(Menu $menu, Request $request, EntityManagerInterface $em): Response
    {
        $etape = new MenuEtape();
        $etape->ordre = $menu->getEtapes()->count() + 1;
        $form = $this->createForm(MenuEtapeType::class, $etape)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $menu->addEtape($etape);
            $em->persist($etape);
            $em->flush();
            $this->addFlash('success', 'Étape ajoutée.');

            return $this->redirectToRoute('menu_show', ['id' => $menu->getId()]);
        }

        return $this->render('menu/show.html.twig', ['menu' => $menu, 'form' => $form]);
    }

    #[Route('/{id}/modifier', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Menu $menu, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(MenuType::class, $menu)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Menu modifié.');

            return $this->redirectToRoute('menu_show', ['id' => $menu->getId()]);
        }

        return $this->formulaire('Modifier « '.$menu->nom.' »', $form, 'menu_show', ['id' => $menu->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Menu $menu, Request $request, EntityManagerInterface $em): Response
    {
        return $this->supprimer($em, $menu, $request, 'del_menu_'.$menu->getId(), 'menu_index');
    }

    #[Route('/etapes/{id}/supprimer', name: 'etape_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function supprimerEtape(MenuEtape $etape, Request $request, EntityManagerInterface $em): Response
    {
        return $this->supprimer($em, $etape, $request, 'del_etape_'.$etape->getId(), 'menu_show', ['id' => $etape->menu->getId()]);
    }
}
