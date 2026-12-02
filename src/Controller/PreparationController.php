<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Preparation;
use App\Entity\PreparationIngredient;
use App\Form\LigneRecetteType;
use App\Form\PreparationType;
use App\Service\StockManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/gerant/preparations', name: 'preparation_')]
final class PreparationController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('preparation/index.html.twig', [
            'preparations' => $em->getRepository(Preparation::class)->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $preparation = new Preparation();
        $form = $this->createForm(PreparationType::class, $preparation)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($preparation);
            $em->flush();
            $this->addFlash('success', 'Préparation créée : ajoutez ses ingrédients.');

            return $this->redirectToRoute('preparation_show', ['id' => $preparation->getId()]);
        }

        return $this->formulaire('Nouvelle préparation de base', $form, 'preparation_index');
    }

    #[Route('/{id}', name: 'show', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function show(Preparation $preparation, Request $request, EntityManagerInterface $em, StockManager $stock): Response
    {
        $ligne = new PreparationIngredient();
        $ligne->preparation = $preparation;
        $form = $this->createForm(LigneRecetteType::class, $ligne)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $preparation->addLigne($ligne);
            $em->persist($ligne);
            $em->flush();
            $stock->rafraichirDisponibilites();
            $this->addFlash('success', 'Ingrédient ajouté à la préparation.');

            return $this->redirectToRoute('preparation_show', ['id' => $preparation->getId()]);
        }

        return $this->render('preparation/show.html.twig', ['preparation' => $preparation, 'form' => $form]);
    }

    #[Route('/{id}/modifier', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Preparation $preparation, Request $request, EntityManagerInterface $em, StockManager $stock): Response
    {
        $form = $this->createForm(PreparationType::class, $preparation)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $stock->rafraichirDisponibilites();
            $this->addFlash('success', 'Préparation modifiée.');

            return $this->redirectToRoute('preparation_show', ['id' => $preparation->getId()]);
        }

        return $this->formulaire('Modifier « '.$preparation->nom.' »', $form, 'preparation_show', ['id' => $preparation->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Preparation $preparation, Request $request, EntityManagerInterface $em): Response
    {
        return $this->supprimer($em, $preparation, $request, 'del_preparation_'.$preparation->getId(), 'preparation_index');
    }

    #[Route('/lignes/{id}/supprimer', name: 'ligne_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function supprimerLigne(PreparationIngredient $ligne, Request $request, EntityManagerInterface $em, StockManager $stock): Response
    {
        $retour = $ligne->preparation->getId();
        $reponse = $this->supprimer($em, $ligne, $request, 'del_prepligne_'.$ligne->getId(), 'preparation_show', ['id' => $retour]);
        $stock->rafraichirDisponibilites();

        return $reponse;
    }
}
