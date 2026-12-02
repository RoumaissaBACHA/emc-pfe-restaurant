<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Ingredient;
use App\Entity\ProduitFournisseur;
use App\Enum\Allergene;
use App\Enum\StatutOff;
use App\Form\AllergenesManuelsType;
use App\Form\ProduitFournisseurType;
use App\Service\OpenFoodFactsService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Produits fournisseurs d’un ingrédient + intégration Open Food Facts (allergènes). */
#[Route('/gerant', name: 'produit_')]
final class ProduitController extends AppController
{
    #[Route('/ingredients/{id}/produits/nouveau', name: 'new', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function new(Ingredient $ingredient, Request $request, EntityManagerInterface $em): Response
    {
        $produit = new ProduitFournisseur();
        $produit->ingredient = $ingredient;
        $form = $this->createForm(ProduitFournisseurType::class, $produit)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($produit);
            $em->flush();
            $this->addFlash('success', 'Produit ajouté. Utilisez « Synchroniser Open Food Facts » pour récupérer les allergènes.');

            return $this->redirectToRoute('ingredient_show', ['id' => $produit->ingredient->getId()]);
        }

        return $this->formulaire('Nouveau produit pour « '.$ingredient->nom.' »', $form, 'ingredient_show', ['id' => $ingredient->getId()]);
    }

    #[Route('/produits/{id}/modifier', name: 'edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function edit(ProduitFournisseur $produit, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(ProduitFournisseurType::class, $produit)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();
            $this->addFlash('success', 'Produit modifié.');

            return $this->redirectToRoute('ingredient_show', ['id' => $produit->ingredient->getId()]);
        }

        return $this->formulaire('Modifier « '.$produit->designation.' »', $form, 'ingredient_show', ['id' => $produit->ingredient->getId()]);
    }

    #[Route('/produits/{id}/supprimer', name: 'delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function delete(ProduitFournisseur $produit, Request $request, EntityManagerInterface $em): Response
    {
        return $this->supprimer($em, $produit, $request, 'del_produit_'.$produit->getId(), 'ingredient_show', ['id' => $produit->ingredient->getId()]);
    }

    #[Route('/produits/{id}/off', name: 'sync', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function synchroniser(ProduitFournisseur $produit, Request $request, EntityManagerInterface $em, OpenFoodFactsService $off): Response
    {
        $this->verifierCsrf($request, 'off_produit_'.$produit->getId());
        $resultat = $off->synchroniser($produit, $request->request->getBoolean('forcer'));
        $em->flush();

        if (StatutOff::TROUVE === $resultat->statut) {
            $this->addFlash([] === $resultat->incoherences && !$resultat->informationAbsente ? 'success' : 'warning', $produit->offMessage ?? 'Allergènes synchronisés depuis Open Food Facts.');
        } else {
            $this->addFlash('warning', ($resultat->message ?? 'Synchronisation impossible.').' Le cache existant est conservé : vous pouvez saisir les allergènes manuellement.');
        }

        return $this->redirectToRoute('ingredient_show', ['id' => $produit->ingredient->getId()]);
    }

    #[Route('/produits/{id}/allergenes', name: 'allergenes', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    public function allergenes(ProduitFournisseur $produit, Request $request, EntityManagerInterface $em, OpenFoodFactsService $off): Response
    {
        $form = $this->createForm(AllergenesManuelsType::class, ['allergenes' => $produit->allergenesEnum()])->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            /** @var list<Allergene> $choisis */
            $choisis = $form->get('allergenes')->getData() ?? [];
            $off->saisirManuellement($produit, array_values($choisis));
            $em->flush();
            $this->addFlash('success', 'Allergènes enregistrés manuellement.');

            return $this->redirectToRoute('ingredient_show', ['id' => $produit->ingredient->getId()]);
        }

        return $this->formulaire('Allergènes de « '.$produit->designation.' »', $form, 'ingredient_show', ['id' => $produit->ingredient->getId()]);
    }
}
