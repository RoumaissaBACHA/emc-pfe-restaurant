<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Ingredient;
use App\Entity\MouvementStock;
use App\Form\IngredientType;
use App\Service\AllergeneResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/gerant/ingredients', name: 'ingredient_')]
final class IngredientController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('ingredient/index.html.twig', [
            'ingredients' => $em->getRepository(Ingredient::class)->findBy([], ['nom' => 'ASC']),
        ]);
    }

    #[Route('/nouveau', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $ingredient = new Ingredient();
        $form = $this->createForm(IngredientType::class, $ingredient)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($ingredient);
            $em->flush();
            $this->addFlash('success', 'Ingrédient créé. Ajoutez un produit fournisseur puis réceptionnez un achat pour alimenter le stock.');

            return $this->redirectToRoute('ingredient_show', ['id' => $ingredient->getId()]);
        }

        return $this->formulaire('Nouvel ingrédient', $form, 'ingredient_index');
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Ingredient $ingredient, EntityManagerInterface $em, AllergeneResolver $resolver): Response
    {
        return $this->render('ingredient/show.html.twig', [
            'ingredient' => $ingredient,
            'allergenes' => $resolver->pourIngredient($ingredient),
            'mouvements' => $em->getRepository(MouvementStock::class)->findBy(['ingredient' => $ingredient], ['createdAt' => 'DESC', 'id' => 'DESC'], 30),
        ]);
    }

    #[Route('/{id}/modifier', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(Ingredient $ingredient, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(IngredientType::class, $ingredient)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Ingrédient modifié.');

            return $this->redirectToRoute('ingredient_show', ['id' => $ingredient->getId()]);
        }

        return $this->formulaire('Modifier « '.$ingredient->nom.' »', $form, 'ingredient_show', ['id' => $ingredient->getId()]);
    }

    #[Route('/{id}/supprimer', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(Ingredient $ingredient, Request $request, EntityManagerInterface $em): Response
    {
        return $this->supprimer($em, $ingredient, $request, 'del_ingredient_'.$ingredient->getId(), 'ingredient_index');
    }
}
