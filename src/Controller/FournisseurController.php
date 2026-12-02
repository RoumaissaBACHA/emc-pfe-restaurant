<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Fournisseur;
use App\Form\FournisseurType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/gerant/fournisseurs', name: 'fournisseur_')]
final class FournisseurController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('fournisseur/index.html.twig', [
            'fournisseurs' => $em->getRepository(Fournisseur::class)->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $fournisseur = new Fournisseur();
        $form = $this->createForm(FournisseurType::class, $fournisseur)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($fournisseur);
            $em->flush();
            $this->addFlash('success', 'Fournisseur créé.');

            return $this->redirectToRoute('fournisseur_index');
        }

        return $this->formulaire('Nouveau fournisseur', $form, 'fournisseur_index');
    }

    #[Route('/{id}/modifier', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Fournisseur $fournisseur, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FournisseurType::class, $fournisseur)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Fournisseur modifié.');

            return $this->redirectToRoute('fournisseur_index');
        }

        return $this->formulaire('Modifier « '.$fournisseur->nom.' »', $form, 'fournisseur_index');
    }

    #[Route('/{id}/supprimer', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Fournisseur $fournisseur, Request $request, EntityManagerInterface $em): Response
    {
        return $this->supprimer($em, $fournisseur, $request, 'del_fournisseur_'.$fournisseur->getId(), 'fournisseur_index');
    }
}
