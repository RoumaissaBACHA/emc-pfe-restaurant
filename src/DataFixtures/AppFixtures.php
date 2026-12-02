<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Fournisseur;
use App\Entity\Ingredient;
use App\Entity\Menu;
use App\Entity\MenuEtape;
use App\Entity\Plat;
use App\Entity\PlatIngredient;
use App\Entity\PlatPreparation;
use App\Entity\Preparation;
use App\Entity\PreparationIngredient;
use App\Entity\ProduitFournisseur;
use App\Entity\Utilisateur;
use App\Enum\Allergene;
use App\Enum\CategoriePlat;
use App\Enum\MotifPerte;
use App\Enum\StatutAllergenes;
use App\Enum\StatutLigne;
use App\Enum\Unite;
use App\Enum\UniteBase;
use App\Service\CommandeService;
use App\Service\RecetteService;
use App\Service\StockManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration : 5 fournisseurs, ~52 ingrédients, 5 préparations de base, 24 plats,
 * 2 menus, des achats, des pertes, un inventaire et ~30 commandes servies (créées via les vrais
 * services métier, donc cohérentes : stocks, mouvements, coûts figés).
 * Prix en MAD. Mot de passe des comptes de démonstration : « Demo-2026! ».
 */
final class AppFixtures extends Fixture
{
    public const MOT_DE_PASSE_DEMO = 'Demo-2026!';

    /** clé => [nom, contact, email, téléphone, délai en jours] */
    private const FOURNISSEURS = [
        'PRIM' => ['Primeur Atlas', 'Hassan El Idrissi', 'commandes@primeur-atlas.example', '+212 528 00 00 01', 1],
        'BOUC' => ['Boucherie du Souss', 'Karim Amrani', 'contact@boucherie-souss.example', '+212 528 00 00 02', 1],
        'CREM' => ['Crèmerie du Sud', 'Salma Benali', 'ventes@cremerie-sud.example', '+212 528 00 00 03', 2],
        'EPIC' => ['Épicerie Grossiste Agadir', 'Youssef Tazi', 'pro@epicerie-agadir.example', '+212 528 00 00 04', 3],
        'BOIS' => ['Boissons Maghreb Distribution', 'Nadia Alaoui', 'b2b@boissons-maghreb.example', '+212 528 00 00 05', 2],
    ];

    /**
     * [nom, unité de base, seuil, cible, fournisseur, qté conditionnement, unité, prix MAD, allergènes, nb conditionnements initiaux, code-barres ?, cas particulier?]
     */
    private const INGREDIENTS = [
        ['Tomate', 'g', 3000, 15000, 'PRIM', 5, 'kg', 30, [], 4, false],
        ['Oignon', 'g', 2000, 10000, 'PRIM', 10, 'kg', 40, [], 2, false],
        ['Ail', 'g', 200, 1000, 'PRIM', 1, 'kg', 60, [], 2, false],
        ['Pomme de terre', 'g', 5000, 20000, 'PRIM', 25, 'kg', 100, [], 1, false],
        ['Carotte', 'g', 2000, 8000, 'PRIM', 10, 'kg', 50, [], 1, false],
        ['Salade romaine', 'piece', 6, 30, 'PRIM', 12, 'piece', 60, [], 2, false],
        ['Courgette', 'g', 2000, 8000, 'PRIM', 5, 'kg', 35, [], 2, false],
        ['Aubergine', 'g', 1500, 6000, 'PRIM', 5, 'kg', 40, [], 1, false],
        ['Poivron', 'g', 1500, 6000, 'PRIM', 5, 'kg', 45, [], 1, false],
        ['Champignon de Paris', 'g', 1000, 5000, 'PRIM', 2, 'kg', 50, [], 2, false],
        ['Citron', 'piece', 10, 40, 'PRIM', 20, 'piece', 30, [], 1, false],
        ['Persil', 'g', 100, 500, 'PRIM', 500, 'g', 15, [], 1, false],
        ['Basilic', 'g', 100, 400, 'PRIM', 200, 'g', 30, [], 1, false],
        ['Menthe fraîche', 'g', 100, 500, 'PRIM', 250, 'g', 20, [], 1, false],
        ['Pomme', 'g', 2000, 8000, 'PRIM', 5, 'kg', 50, [], 1, false],
        ['Fraise', 'g', 1000, 4000, 'PRIM', 2, 'kg', 80, [], 1, false],
        ['Filet de bœuf', 'g', 2000, 6000, 'BOUC', 2, 'kg', 520, [], 2, false],
        ['Bœuf haché', 'g', 2000, 6000, 'BOUC', 2, 'kg', 160, [], 2, false],
        ['Poulet fermier', 'g', 4000, 12000, 'BOUC', 3, 'kg', 150, [], 2, false],
        ['Agneau épaule', 'g', 3000, 9000, 'BOUC', 3, 'kg', 220, [], 2, false],
        ['Saumon frais', 'g', 1500, 5000, 'BOUC', 1, 'kg', 280, ['fish'], 2, false],
        ['Crevette', 'g', 1000, 3000, 'BOUC', 1, 'kg', 260, ['crustaceans'], 2, false],
        ['Lardons', 'g', 500, 2000, 'BOUC', 1, 'kg', 110, [], 2, true],
        ['Lait entier', 'ml', 3000, 12000, 'CREM', 6, 'l', 9, ['milk'], 3, true],
        ['Crème liquide', 'ml', 1500, 5000, 'CREM', 1, 'l', 35, ['milk'], 5, true],
        ['Beurre', 'g', 1000, 4000, 'CREM', 1, 'kg', 90, ['milk'], 4, true],
        ['Œuf', 'piece', 30, 120, 'CREM', 30, 'piece', 45, ['eggs'], 4, true],
        ['Parmesan', 'g', 300, 1000, 'CREM', 1, 'kg', 280, ['milk'], 2, true],
        ['Mozzarella', 'g', 500, 2000, 'CREM', 1, 'kg', 120, ['milk'], 3, true],
        ['Mascarpone', 'g', 500, 1500, 'CREM', 500, 'g', 60, ['milk'], 3, true],
        ['Glace vanille', 'ml', 1000, 4000, 'CREM', 2, 'l', 70, ['milk', 'eggs'], 2, true],
        ['Farine T55', 'g', 3000, 10000, 'EPIC', 25, 'kg', 250, ['gluten'], 1, true],
        ['Sucre', 'g', 2000, 8000, 'EPIC', 10, 'kg', 80, [], 1, true],
        ['Sel fin', 'g', 500, 2000, 'EPIC', 1, 'kg', 5, [], 3, true],
        ['Poivre noir', 'g', 50, 300, 'EPIC', 250, 'g', 60, [], 1, true],
        ['Huile d’olive', 'ml', 2000, 8000, 'EPIC', 5, 'l', 200, [], 2, true],
        ['Riz basmati', 'g', 2000, 8000, 'EPIC', 5, 'kg', 90, [], 1, true],
        ['Spaghetti', 'g', 2000, 8000, 'EPIC', 5, 'kg', 60, ['gluten'], 1, true],
        ['Pain burger', 'piece', 10, 40, 'EPIC', 24, 'piece', 48, ['gluten', 'sesame-seeds'], 2, true],
        ['Baguette', 'piece', 5, 20, 'EPIC', 20, 'piece', 20, ['gluten'], 2, true],
        ['Chocolat noir', 'g', 500, 2000, 'EPIC', 1, 'kg', 180, ['soybeans'], 2, true, 'incoherent'],
        ['Café moulu', 'g', 500, 2000, 'EPIC', 1, 'kg', 210, [], 2, true],
        ['Sauce soja', 'ml', 100, 500, 'EPIC', 1, 'l', 45, [], 1, true, 'inconnu'],
        ['Moutarde', 'g', 200, 800, 'EPIC', 1, 'kg', 40, ['mustard'], 1, true],
        ['Vinaigre balsamique', 'ml', 250, 1000, 'EPIC', 1, 'l', 70, ['sulphur-dioxide-and-sulphites'], 1, true],
        ['Amandes', 'g', 300, 1500, 'EPIC', 1, 'kg', 190, ['nuts'], 1, true],
        ['Miel', 'g', 200, 800, 'EPIC', 1, 'kg', 120, [], 1, true],
        ['Vin blanc de cuisine', 'ml', 500, 3000, 'EPIC', 1, 'l', 40, ['sulphur-dioxide-and-sulphites'], 2, true],
        ['Eau minérale 50 cl', 'piece', 24, 120, 'BOIS', 24, 'piece', 60, [], 3, true],
        ['Soda cola 33 cl', 'piece', 24, 120, 'BOIS', 24, 'piece', 96, [], 3, true],
        ['Jus d’orange', 'ml', 2000, 8000, 'BOIS', 5, 'l', 60, [], 2, false],
        ['Thé vert', 'g', 100, 500, 'BOIS', 500, 'g', 70, [], 1, true],
    ];

    /** nom => [rendement, unité de base, description, [[ingrédient, quantité, unité]]] */
    private const PREPARATIONS = [
        'Sauce tomate maison' => [2000, 'g', 'Tomates mijotées, ail, basilic.', [['Tomate', 2500, 'g'], ['Oignon', 200, 'g'], ['Ail', 30, 'g'], ['Huile d’olive', 60, 'ml'], ['Basilic', 20, 'g'], ['Sel fin', 15, 'g'], ['Sucre', 20, 'g']]],
        'Pâte brisée' => [1000, 'g', 'Pâte pour tartes et quiches.', [['Farine T55', 600, 'g'], ['Beurre', 300, 'g'], ['Œuf', 2, 'piece'], ['Sel fin', 10, 'g']]],
        'Fond de volaille' => [3000, 'ml', 'Fond clair de volaille.', [['Poulet fermier', 1500, 'g'], ['Carotte', 300, 'g'], ['Oignon', 300, 'g'], ['Persil', 20, 'g'], ['Sel fin', 15, 'g']]],
        'Vinaigrette maison' => [500, 'ml', 'Vinaigrette à la moutarde.', [['Huile d’olive', 300, 'ml'], ['Vinaigre balsamique', 100, 'ml'], ['Moutarde', 30, 'g'], ['Sel fin', 5, 'g'], ['Poivre noir', 2, 'g']]],
        'Crème pâtissière' => [1000, 'g', 'Crème pour tartes et desserts.', [['Lait entier', 600, 'ml'], ['Œuf', 5, 'piece'], ['Sucre', 150, 'g'], ['Farine T55', 50, 'g']]],
    ];

    /** [nom, catégorie, prix TTC, description, [[ingrédient, qté, unité]], [[préparation, qté, unité]]] */
    private const PLATS = [
        ['Salade César', 'entree', 55, 'Romaine, poulet, parmesan, croûtons.', [['Salade romaine', 0.5, 'piece'], ['Poulet fermier', 80, 'g'], ['Parmesan', 20, 'g'], ['Baguette', 0.1, 'piece']], [['Vinaigrette maison', 40, 'ml']]],
        ['Velouté de champignons', 'entree', 48, 'Crème de champignons de Paris.', [['Champignon de Paris', 200, 'g'], ['Oignon', 50, 'g'], ['Crème liquide', 50, 'ml'], ['Beurre', 10, 'g']], [['Fond de volaille', 300, 'ml']]],
        ['Tartare de saumon', 'entree', 75, 'Saumon cru, citron, soja.', [['Saumon frais', 120, 'g'], ['Citron', 0.25, 'piece'], ['Huile d’olive', 10, 'ml'], ['Persil', 3, 'g'], ['Sauce soja', 5, 'ml']], []],
        ['Bruschetta tomate-mozzarella', 'entree', 45, 'Pain grillé, tomate, mozzarella, basilic.', [['Baguette', 0.25, 'piece'], ['Tomate', 100, 'g'], ['Mozzarella', 50, 'g'], ['Basilic', 3, 'g'], ['Huile d’olive', 10, 'ml']], []],
        ['Spaghetti sauce tomate', 'plat', 65, 'Spaghetti, sauce tomate maison, parmesan.', [['Spaghetti', 120, 'g'], ['Parmesan', 10, 'g']], [['Sauce tomate maison', 200, 'g']]],
        ['Spaghetti carbonara', 'plat', 75, 'Lardons, œuf, parmesan, crème.', [['Spaghetti', 120, 'g'], ['Lardons', 60, 'g'], ['Œuf', 1, 'piece'], ['Parmesan', 25, 'g'], ['Crème liquide', 30, 'ml'], ['Poivre noir', 1, 'g']], []],
        ['Poulet rôti pommes grenailles', 'plat', 95, 'Demi-poulet fermier rôti.', [['Poulet fermier', 350, 'g'], ['Pomme de terre', 250, 'g'], ['Ail', 5, 'g'], ['Beurre', 15, 'g']], [['Fond de volaille', 80, 'ml']]],
        ['Tajine d’agneau aux amandes', 'plat', 125, 'Agneau mijoté, miel et amandes.', [['Agneau épaule', 300, 'g'], ['Oignon', 80, 'g'], ['Amandes', 30, 'g'], ['Miel', 15, 'g'], ['Huile d’olive', 15, 'ml'], ['Carotte', 100, 'g']], []],
        ['Filet de bœuf sauce moutarde', 'plat', 160, 'Filet de bœuf, sauce à la moutarde.', [['Filet de bœuf', 200, 'g'], ['Moutarde', 15, 'g'], ['Crème liquide', 60, 'ml'], ['Pomme de terre', 200, 'g'], ['Beurre', 15, 'g']], [['Fond de volaille', 60, 'ml']]],
        ['Pavé de saumon riz basmati', 'plat', 135, 'Saumon rôti, riz, crème citronnée.', [['Saumon frais', 180, 'g'], ['Riz basmati', 100, 'g'], ['Citron', 0.25, 'piece'], ['Crème liquide', 40, 'ml'], ['Beurre', 10, 'g']], []],
        ['Burger maison', 'plat', 85, 'Bœuf haché, mozzarella, frites.', [['Pain burger', 1, 'piece'], ['Bœuf haché', 180, 'g'], ['Mozzarella', 30, 'g'], ['Tomate', 50, 'g'], ['Salade romaine', 0.1, 'piece'], ['Oignon', 20, 'g'], ['Pomme de terre', 200, 'g']], []],
        ['Gratin de légumes', 'plat', 70, 'Courgette, aubergine, poivron gratinés.', [['Courgette', 150, 'g'], ['Aubergine', 100, 'g'], ['Poivron', 80, 'g'], ['Mozzarella', 60, 'g']], [['Sauce tomate maison', 120, 'g']]],
        ['Crevettes à l’ail', 'plat', 120, 'Crevettes sautées, beurre persillé.', [['Crevette', 200, 'g'], ['Ail', 10, 'g'], ['Beurre', 20, 'g'], ['Persil', 3, 'g'], ['Vin blanc de cuisine', 40, 'ml'], ['Citron', 0.25, 'piece']], []],
        ['Quiche lorraine', 'plat', 70, 'Lardons, œuf, crème.', [['Lardons', 80, 'g'], ['Œuf', 1, 'piece'], ['Crème liquide', 80, 'ml']], [['Pâte brisée', 150, 'g']]],
        ['Tarte aux pommes', 'dessert', 50, 'Tarte fine, crème pâtissière.', [['Pomme', 200, 'g'], ['Sucre', 30, 'g'], ['Beurre', 15, 'g']], [['Pâte brisée', 120, 'g'], ['Crème pâtissière', 60, 'g']]],
        ['Fondant au chocolat', 'dessert', 55, 'Cœur coulant.', [['Chocolat noir', 80, 'g'], ['Beurre', 50, 'g'], ['Œuf', 1, 'piece'], ['Sucre', 40, 'g'], ['Farine T55', 20, 'g']], []],
        ['Crème brûlée', 'dessert', 45, 'Vanille, sucre caramélisé.', [['Crème liquide', 150, 'ml'], ['Œuf', 1, 'piece'], ['Sucre', 30, 'g']], []],
        ['Salade de fraises mascarpone', 'dessert', 50, 'Fraises fraîches et mascarpone.', [['Fraise', 150, 'g'], ['Mascarpone', 60, 'g'], ['Sucre', 15, 'g'], ['Citron', 0.1, 'piece']], []],
        ['Coupe glacée vanille', 'dessert', 40, 'Glace vanille, amandes, miel.', [['Glace vanille', 150, 'ml'], ['Amandes', 10, 'g'], ['Miel', 10, 'g']], []],
        ['Eau minérale 50 cl', 'boisson', 10, null, [['Eau minérale 50 cl', 1, 'piece']], []],
        ['Soda cola 33 cl', 'boisson', 15, null, [['Soda cola 33 cl', 1, 'piece']], []],
        ['Thé à la menthe', 'boisson', 20, 'Thé vert, menthe fraîche.', [['Thé vert', 5, 'g'], ['Menthe fraîche', 10, 'g'], ['Sucre', 15, 'g']], []],
        ['Jus d’orange pressé', 'boisson', 25, null, [['Jus d’orange', 250, 'ml']], []],
        ['Café expresso', 'boisson', 15, null, [['Café moulu', 8, 'g']], []],
    ];

    /** [nom, prix, description, [[étape, [plats…]]]] */
    private const MENUS = [
        ['Menu du midi', 120, 'Entrée + plat + dessert au choix.', [
            ['Entrée', ['Salade César', 'Velouté de champignons', 'Bruschetta tomate-mozzarella']],
            ['Plat', ['Spaghetti sauce tomate', 'Quiche lorraine', 'Gratin de légumes']],
            ['Dessert', ['Tarte aux pommes', 'Crème brûlée', 'Salade de fraises mascarpone']],
        ]],
        ['Menu gourmand', 210, 'Le grand menu du chef.', [
            ['Entrée', ['Tartare de saumon', 'Salade César']],
            ['Plat', ['Filet de bœuf sauce moutarde', 'Pavé de saumon riz basmati', 'Tajine d’agneau aux amandes']],
            ['Dessert', ['Fondant au chocolat', 'Coupe glacée vanille']],
        ]],
    ];

    /** @var array<string, Ingredient> */
    private array $ingredients = [];
    /** @var array<string, ProduitFournisseur> */
    private array $produits = [];
    /** @var array<string, Preparation> */
    private array $preparations = [];
    /** @var array<string, Plat> */
    private array $plats = [];

    private ObjectManager $om;

    public function __construct(
        private readonly UserPasswordHasherInterface $hasher,
        private readonly StockManager $stock,
        private readonly RecetteService $recettes,
        private readonly CommandeService $commandes,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $this->om = $manager;
        mt_srand(2026);
        $utilisateurs = $this->utilisateurs($manager);
        $fournisseurs = $this->fournisseurs($manager);
        $this->ingredients($manager, $fournisseurs);
        $this->preparations($manager);
        $this->plats($manager);
        $this->menus($manager);
        $manager->flush();

        foreach (self::INGREDIENTS as $i => $ligne) {
            $this->stock->enregistrerAchat($this->produits[$ligne[0]], (float) $ligne[9], $utilisateurs['gerant']);
        }
        $this->stock->rafraichirDisponibilites();

        $this->historique($utilisateurs['serveur']);
        $this->pertesEtInventaire($utilisateurs['gerant']);
        $this->stock->rafraichirDisponibilites();
    }

    /** @return array<string, Utilisateur> */
    private function utilisateurs(ObjectManager $manager): array
    {
        $resultat = [];
        foreach ([
            'gerant' => ['gerant@restaurant.test', 'Amina Gérante', 'ROLE_GERANT'],
            'serveur' => ['serveur@restaurant.test', 'Omar Serveur', 'ROLE_SERVEUR'],
            'cuisine' => ['cuisine@restaurant.test', 'Leïla Cuisine', 'ROLE_CUISINE'],
        ] as $cle => [$email, $nom, $role]) {
            $u = new Utilisateur();
            $u->email = $email;
            $u->nom = $nom;
            $u->roles = [$role];
            $u->password = $this->hasher->hashPassword($u, self::MOT_DE_PASSE_DEMO);
            $manager->persist($u);
            $resultat[$cle] = $u;
        }

        return $resultat;
    }

    /** @return array<string, Fournisseur> */
    private function fournisseurs(ObjectManager $manager): array
    {
        $resultat = [];
        foreach (self::FOURNISSEURS as $cle => [$nom, $contact, $email, $tel, $delai]) {
            $f = new Fournisseur();
            $f->nom = $nom;
            $f->contact = $contact;
            $f->email = $email;
            $f->telephone = $tel;
            $f->delaiLivraisonJours = $delai;
            $manager->persist($f);
            $resultat[$cle] = $f;
        }

        return $resultat;
    }

    /** @param array<string, Fournisseur> $fournisseurs */
    private function ingredients(ObjectManager $manager, array $fournisseurs): void
    {
        foreach (self::INGREDIENTS as $n => $d) {
            [$nom, $base, $seuil, $cible, $fKey, $cq, $cu, $prix, $allergenes, , $ean] = $d;
            $special = $d[11] ?? null;

            $ing = new Ingredient();
            $ing->nom = $nom;
            $ing->uniteBase = UniteBase::from($base);
            $ing->seuilAlerte = (float) $seuil;
            $ing->stockCible = (float) $cible;
            $manager->persist($ing);

            $p = new ProduitFournisseur();
            $p->ingredient = $ing;
            $p->fournisseur = $fournisseurs[$fKey];
            $p->designation = $nom.' '.$cq.' '.$cu;
            $p->conditionnementQuantite = (float) $cq;
            $p->conditionnementUnite = Unite::from($cu);
            $p->prixAchat = (float) $prix;
            $p->allergenes = $allergenes;
            if ($ean) {
                $p->codeBarres = $this->ean13($n);
                $p->statutAllergenes = StatutAllergenes::CONFIRME;
                $p->sourceAllergenes = 'off';
                $p->allergenesMajAt = new \DateTimeImmutable('-3 days');
            } else {
                $p->statutAllergenes = StatutAllergenes::MANUEL;
                $p->sourceAllergenes = 'manuel';
                $p->allergenesMajAt = new \DateTimeImmutable('-10 days');
            }
            if ('inconnu' === $special) {
                $p->statutAllergenes = StatutAllergenes::INCONNU;
                $p->allergenes = [];
                $p->sourceAllergenes = null;
                $p->allergenesMajAt = null;
                $p->offMessage = 'Fiche Open Food Facts sans information allergène.';
            } elseif ('incoherent' === $special) {
                $p->statutAllergenes = StatutAllergenes::INCOHERENT;
                $p->definirAllergenes([Allergene::SOJA, Allergene::LAIT]);
                $p->offMessage = 'Le texte des ingrédients évoque « Lait » sans que ce soit déclaré comme allergène.';
            }
            $manager->persist($p);

            $this->ingredients[$nom] = $ing;
            $this->produits[$nom] = $p;
        }
    }

    private function preparations(ObjectManager $manager): void
    {
        foreach (self::PREPARATIONS as $nom => [$rendement, $base, $description, $lignes]) {
            $prep = new Preparation();
            $prep->nom = $nom;
            $prep->description = $description;
            $prep->rendementQuantite = (float) $rendement;
            $prep->rendementUnite = UniteBase::from($base);
            foreach ($lignes as [$ing, $q, $u]) {
                $l = new PreparationIngredient();
                $l->ingredient = $this->ingredients[$ing];
                $l->quantite = (float) $q;
                $l->unite = Unite::from($u);
                $prep->addLigne($l);
            }
            $manager->persist($prep);
            $this->preparations[$nom] = $prep;
        }
    }

    private function plats(ObjectManager $manager): void
    {
        foreach (self::PLATS as [$nom, $cat, $prix, $description, $ings, $preps]) {
            $plat = new Plat();
            $plat->nom = $nom;
            $plat->categorie = CategoriePlat::from($cat);
            $plat->prixVente = (float) $prix;
            $plat->description = $description;
            foreach ($ings as [$ing, $q, $u]) {
                $l = new PlatIngredient();
                $l->ingredient = $this->ingredients[$ing];
                $l->quantite = (float) $q;
                $l->unite = Unite::from($u);
                $plat->addIngredient($l);
            }
            foreach ($preps as [$prep, $q, $u]) {
                $l = new PlatPreparation();
                $l->preparation = $this->preparations[$prep];
                $l->quantite = (float) $q;
                $l->unite = Unite::from($u);
                $plat->addPreparation($l);
            }
            $manager->persist($plat);
            $this->plats[$nom] = $plat;
        }
    }

    private function menus(ObjectManager $manager): void
    {
        foreach (self::MENUS as [$nom, $prix, $description, $etapes]) {
            $menu = new Menu();
            $menu->nom = $nom;
            $menu->prix = (float) $prix;
            $menu->description = $description;
            foreach ($etapes as $ordre => [$libelle, $noms]) {
                $etape = new MenuEtape();
                $etape->nom = $libelle;
                $etape->ordre = $ordre + 1;
                foreach ($noms as $nomPlat) {
                    $etape->addPlat($this->plats[$nomPlat]);
                }
                $menu->addEtape($etape);
            }
            $manager->persist($menu);
        }
    }

    /** ~30 commandes servies, créées via les services (stocks et coûts figés cohérents). */
    private function historique(Utilisateur $serveur): void
    {
        $cuisine = array_values(array_filter($this->plats, static fn (Plat $p): bool => CategoriePlat::BOISSON !== $p->categorie));
        $boissons = array_values(array_filter($this->plats, static fn (Plat $p): bool => CategoriePlat::BOISSON === $p->categorie));

        for ($n = 0; $n < 30; ++$n) {
            $commande = $this->commandes->ouvrir((string) mt_rand(1, 20), mt_rand(1, 4), $serveur);
            $choix = [];
            for ($k = mt_rand(2, 4); $k > 0; --$k) {
                $choix[] = $cuisine[array_rand($cuisine)];
            }
            $choix[] = $boissons[array_rand($boissons)];

            $lignes = [];
            foreach ($choix as $plat) {
                if (!$this->recettes->estDisponible($plat)) {
                    continue;
                }
                $lignes[] = $ligne = $this->commandes->ajouterPlat($commande, $plat, 1);
                if (1 === count($lignes)) {
                    $this->commandes->envoyerEnCuisine($commande);
                }
                $this->commandes->changerStatut($ligne, StatutLigne::EN_PREPARATION);
                $this->commandes->changerStatut($ligne, StatutLigne::PRETE);
            }
            foreach ($lignes as $ligne) {
                $this->commandes->changerStatut($ligne, StatutLigne::SERVIE);
            }
            $date = new \DateTimeImmutable(sprintf('-%d days %02d:%02d', mt_rand(0, 9), mt_rand(12, 21), mt_rand(0, 59)));
            $commande->createdAt = $date;
            if (null !== $commande->closedAt) {
                $commande->closedAt = $date->modify('+55 minutes');
            }
        }
        $this->om->flush();
    }

    private function pertesEtInventaire(Utilisateur $gerant): void
    {
        $this->stock->enregistrerPerte($this->ingredients['Saumon frais'], 200, Unite::G, MotifPerte::PEREMPTION, 'Lot non utilisé à temps', $gerant);
        $this->stock->enregistrerPerte($this->ingredients['Fraise'], 400, Unite::G, MotifPerte::CASSE, 'Barquette écrasée', $gerant);
        $this->stock->enregistrerPerte($this->ingredients['Crème liquide'], 0.5, Unite::L, MotifPerte::ERREUR_CUISINE, 'Crème tranchée', $gerant);

        $tomate = $this->ingredients['Tomate'];
        $oeuf = $this->ingredients['Œuf'];
        $lait = $this->ingredients['Lait entier'];
        $this->stock->inventaire([
            ['ingredient' => $tomate, 'quantite' => max(0.0, $tomate->stockActuel - 300), 'unite' => Unite::G],
            ['ingredient' => $oeuf, 'quantite' => max(0.0, $oeuf->stockActuel - 3), 'unite' => Unite::PIECE],
            ['ingredient' => $lait, 'quantite' => $lait->stockActuel, 'unite' => Unite::ML],
        ], $gerant);
    }

    /** EAN-13 de démonstration (préfixe 611 = Maroc) avec clé de contrôle valide. */
    private function ean13(int $n): string
    {
        $base = '611'.str_pad((string) (10000 + $n * 37), 9, '0', STR_PAD_LEFT);
        $somme = 0;
        foreach (str_split($base) as $i => $c) {
            $somme += (int) $c * (0 === $i % 2 ? 1 : 3);
        }

        return $base.((10 - $somme % 10) % 10);
    }
}
