<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Plat;
use App\Entity\PlatIngredient;
use App\Entity\PlatPreparation;
use App\Form\LignePreparationType;
use App\Form\LigneRecetteType;
use App\Form\PlatType;
use App\Service\AllergeneResolver;
use App\Service\RecetteService;
use App\Service\StockManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/gerant/plats', name: 'plat_')]
final class PlatController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em, RecetteService $recettes): Response
    {
        $plats = $em->getRepository(Plat::class)->findBy([], ['nom' => 'ASC']);
        $couts = [];
        foreach ($plats as $plat) {
            $couts[$plat->getId()] = $recettes->coutMatiere($plat);
        }

        return $this->render('plat/index.html.twig', ['plats' => $plats, 'couts' => $couts]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $plat = new Plat();
        $form = $this->createForm(PlatType::class, $plat)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($plat);
            $em->flush();
            $this->addFlash('success', 'Plat créé : décrivez maintenant sa recette.');

            return $this->redirectToRoute('plat_show', ['id' => $plat->getId()]);
        }

        return $this->formulaire('Nouveau plat', $form, 'plat_index');
    }

    #[Route('/{id}', name: 'show', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function show(Plat $plat, Request $request, EntityManagerInterface $em, StockManager $stock, RecetteService $recettes, AllergeneResolver $resolver): Response
    {
        $ligneIng = new PlatIngredient();
        $ligneIng->plat = $plat;
        $formIng = $this->createForm(LigneRecetteType::class, $ligneIng)->handleRequest($request);
        if ($formIng->isSubmitted() && $formIng->isValid()) {
            $plat->addIngredient($ligneIng);
            $em->persist($ligneIng);
            $em->flush();
            $stock->rafraichirDisponibilites();
            $this->addFlash('success', 'Ingrédient ajouté à la recette.');

            return $this->redirectToRoute('plat_show', ['id' => $plat->getId()]);
        }

        $lignePrep = new PlatPreparation();
        $lignePrep->plat = $plat;
        $formPrep = $this->createForm(LignePreparationType::class, $lignePrep)->handleRequest($request);
        if ($formPrep->isSubmitted() && $formPrep->isValid()) {
            $plat->addPreparation($lignePrep);
            $em->persist($lignePrep);
            $em->flush();
            $stock->rafraichirDisponibilites();
            $this->addFlash('success', 'Préparation ajoutée à la recette.');

            return $this->redirectToRoute('plat_show', ['id' => $plat->getId()]);
        }

        $cout = $recettes->coutMatiere($plat);

        return $this->render('plat/show.html.twig', [
            'plat' => $plat,
            'formIng' => $formIng,
            'formPrep' => $formPrep,
            'cout' => $cout,
            'marge' => $plat->prixHt() - $cout,
            'allergenes' => $resolver->pourPlat($plat),
            'manquants' => $recettes->manquants([$plat]),
        ]);
    }

    #[Route('/{id}/modifier', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Plat $plat, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(PlatType::class, $plat)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Plat modifié.');

            return $this->redirectToRoute('plat_show', ['id' => $plat->getId()]);
        }

        return $this->formulaire('Modifier « '.$plat->nom.' »', $form, 'plat_show', ['id' => $plat->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Plat $plat, Request $request, EntityManagerInterface $em): Response
    {
        return $this->supprimer($em, $plat, $request, 'del_plat_'.$plat->getId(), 'plat_index');
    }

    #[Route('/lignes-ingredient/{id}/supprimer', name: 'ingredient_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function supprimerIngredient(PlatIngredient $ligne, Request $request, EntityManagerInterface $em, StockManager $stock): Response
    {
        $id = $ligne->plat->getId();
        $reponse = $this->supprimer($em, $ligne, $request, 'del_plating_'.$ligne->getId(), 'plat_show', ['id' => $id]);
        $stock->rafraichirDisponibilites();

        return $reponse;
    }

    #[Route('/lignes-preparation/{id}/supprimer', name: 'preparation_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function supprimerPreparation(PlatPreparation $ligne, Request $request, EntityManagerInterface $em, StockManager $stock): Response
    {
        $id = $ligne->plat->getId();
        $reponse = $this->supprimer($em, $ligne, $request, 'del_platprep_'.$ligne->getId(), 'plat_show', ['id' => $id]);
        $stock->rafraichirDisponibilites();

        return $reponse;
    }
}
