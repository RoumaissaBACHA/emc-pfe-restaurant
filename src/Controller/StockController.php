<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Ingredient;
use App\Entity\MouvementStock;
use App\Entity\ProduitFournisseur;
use App\Enum\Unite;
use App\Enum\UniteBase;
use App\Form\PerteType;
use App\Service\StockManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/gerant/stock', name: 'stock_')]
final class StockController extends AppController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(EntityManagerInterface $em): Response
    {
        return $this->render('stock/index.html.twig', [
            'ingredients' => $em->getRepository(Ingredient::class)->findBy([], ['nom' => 'ASC']),
            'produits' => $em->getRepository(ProduitFournisseur::class)->findBy([], ['designation' => 'ASC']),
            'mouvements' => $em->getRepository(MouvementStock::class)->findBy([], ['createdAt' => 'DESC', 'id' => 'DESC'], 40),
        ]);
    }

    #[Route('/achat', name: 'achat', methods: ['POST'])]
    public function achat(Request $request, EntityManagerInterface $em, StockManager $stock): Response
    {
        $this->verifierCsrf($request, 'stock_achat');
        $produit = $em->find(ProduitFournisseur::class, (int) $request->request->get('produit'));
        $nombre = (float) str_replace(',', '.', (string) $request->request->get('nombre', '0'));
        try {
            if (null === $produit) {
                throw new \DomainException('Produit introuvable.');
            }
            $stock->enregistrerAchat($produit, $nombre, $this->getUser());
            $this->addFlash('success', sprintf('Achat enregistré : %s × « %s ».', $nombre, $produit->designation));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('stock_index');
    }

    #[Route('/perte', name: 'perte', methods: ['GET', 'POST'])]
    public function perte(Request $request, StockManager $stock): Response
    {
        $form = $this->createForm(PerteType::class)->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $d = $form->getData();
            try {
                $stock->enregistrerPerte($d['ingredient'], (float) $d['quantite'], $d['unite'], $d['motif'], $d['commentaire'] ?? null, $this->getUser());
                $this->addFlash('success', 'Perte enregistrée.');

                return $this->redirectToRoute('stock_index');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->formulaire('Déclarer une perte', $form, 'stock_index');
    }

    #[Route('/inventaire', name: 'inventaire', methods: ['GET', 'POST'])]
    public function inventaire(Request $request, EntityManagerInterface $em, StockManager $stock): Response
    {
        $ingredients = $em->getRepository(Ingredient::class)->findBy([], ['nom' => 'ASC']);
        $unites = [];
        foreach (UniteBase::cases() as $base) {
            $unites[$base->value] = Unite::pourBase($base);
        }

        if ($request->isMethod('POST')) {
            $this->verifierCsrf($request, 'stock_inventaire');
            $quantites = $request->request->all('quantite');
            $choixUnites = $request->request->all('unite');
            $comptages = [];
            foreach ($ingredients as $ingredient) {
                $brut = trim((string) ($quantites[$ingredient->getId()] ?? ''));
                if ('' === $brut) {
                    continue;
                }
                $comptages[] = [
                    'ingredient' => $ingredient,
                    'quantite' => (float) str_replace(',', '.', $brut),
                    'unite' => Unite::tryFrom((string) ($choixUnites[$ingredient->getId()] ?? '')) ?? Unite::pourBase($ingredient->uniteBase)[0],
                ];
            }
            try {
                $ecarts = $stock->inventaire($comptages, $this->getUser());

                return $this->render('stock/inventaire_resultat.html.twig', ['ecarts' => $ecarts]);
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('stock/inventaire.html.twig', ['ingredients' => $ingredients, 'unites' => $unites]);
    }
}
