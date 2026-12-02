<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Entity\Fournisseur;
use App\Entity\Ingredient;
use App\Entity\Plat;
use App\Entity\PlatIngredient;
use App\Entity\PlatPreparation;
use App\Entity\Preparation;
use App\Entity\PreparationIngredient;
use App\Entity\ProduitFournisseur;
use App\Enum\Unite;
use App\Enum\UniteBase;

/** Fabriques d’entités (non persistées) pour les tests. */
trait Builders
{
    protected function ingredient(string $nom, UniteBase $base = UniteBase::G, float $stock = 0.0, float $cump = 0.0): Ingredient
    {
        $i = new Ingredient();
        $i->nom = $nom;
        $i->uniteBase = $base;
        $i->stockActuel = $stock;
        $i->coutMoyenUnitaire = $cump;

        return $i;
    }

    protected function plat(string $nom, float $prix = 100.0): Plat
    {
        $p = new Plat();
        $p->nom = $nom;
        $p->prixVente = $prix;

        return $p;
    }

    protected function utilise(Plat $plat, Ingredient $ingredient, float $quantite, Unite $unite): PlatIngredient
    {
        $l = new PlatIngredient();
        $l->ingredient = $ingredient;
        $l->quantite = $quantite;
        $l->unite = $unite;
        $plat->addIngredient($l);

        return $l;
    }

    protected function preparation(string $nom, float $rendement, UniteBase $unite = UniteBase::G): Preparation
    {
        $p = new Preparation();
        $p->nom = $nom;
        $p->rendementQuantite = $rendement;
        $p->rendementUnite = $unite;

        return $p;
    }

    protected function composePreparation(Preparation $prep, Ingredient $ingredient, float $quantite, Unite $unite): void
    {
        $l = new PreparationIngredient();
        $l->ingredient = $ingredient;
        $l->quantite = $quantite;
        $l->unite = $unite;
        $prep->addLigne($l);
    }

    protected function utilisePreparation(Plat $plat, Preparation $prep, float $quantite, Unite $unite): void
    {
        $l = new PlatPreparation();
        $l->preparation = $prep;
        $l->quantite = $quantite;
        $l->unite = $unite;
        $plat->addPreparation($l);
    }

    protected function produit(Ingredient $ingredient, float $conditionnement, Unite $unite, float $prix): ProduitFournisseur
    {
        $f = new Fournisseur();
        $f->nom = 'Fournisseur test';
        $p = new ProduitFournisseur();
        $p->ingredient = $ingredient;
        $p->fournisseur = $f;
        $p->designation = $ingredient->nom.' test';
        $p->conditionnementQuantite = $conditionnement;
        $p->conditionnementUnite = $unite;
        $p->prixAchat = $prix;

        return $p;
    }
}
