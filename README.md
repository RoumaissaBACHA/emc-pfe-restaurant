# Restaurant : carte, cuisine et stocks

**PFE Challenge EMC, sujet choisi : n°2 « Gestion d’un restaurant : carte, cuisine et stocks ».**
Stack : Symfony 7.4, PHP 8.2+ (8.3 en Docker), MySQL 8, Doctrine ORM + migrations, Twig.

## Niveaux atteints

| Niveau | Statut | Contenu |
|---|---|---|
| 1 : Modéliser | Fait | 14 entités, migration MySQL, fixtures réalistes (24 plats, 52 ingrédients, 5 préparations de base, 5 fournisseurs, 2 menus), back-office CRUD |
| 2 : Règles | Fait | `StockManager` (unités, transactions, `PESSIMISTIC_WRITE`, stock ≥ 0, indisponibilité automatique, pertes, inventaire), tests PHPUnit |
| 3 : Produit | Fait | Rôles serveur / cuisine / gérant, prise de commande, écran cuisine, tableau de bord |
| 4 : API externe | Fait | Open Food Facts : allergènes par code-barres, cache local, saisie manuelle |
| 5 : Livrer | Fait | `compose.yaml`, `Dockerfile`, `INSTALL.md` |

## Lancement rapide

```bash
docker compose up --build
# puis http://localhost:8080 (comptes de démonstration dans INSTALL.md)
```

Tests : `docker compose exec app vendor/bin/phpunit`. Détails dans [INSTALL.md](INSTALL.md).

## Ce qui fonctionne

- **Carte** : plats, menus « au choix » (étapes), prix TTC, TVA 10 %, allergènes affichés sur la carte publique `/carte`.
- **Recettes** : ingrédients + quantités avec unités (g, kg, ml, cl, l, pièce) et **préparations de base** partagées entre plats.
- **Stock** : achats (coût moyen pondéré), consommation automatique, pertes avec motif, inventaire avec écarts, journal de mouvements.
- **Règles** : stock jamais négatif (vérification + verrou + CHECK MySQL), plat indisponible dès qu’un ingrédient manque (et à nouveau disponible après réapprovisionnement).
- **Salle / cuisine** : commande par table, envoi en cuisine, statuts par plat (en attente → en préparation → prête → servie).
- **Gérant** : marge théorique et réelle par plat (coût matière **figé** au service), plats les plus vendus, suggestions de réapprovisionnement (produit le moins cher, nombre de conditionnements, coût).
- **Open Food Facts** : recherche par EAN, cache sur le produit, cas absent / incohérent / erreur API gérés, saisie manuelle prioritaire.

## Ce qui reste à faire / limites connues

- Les quantités et prix sont stockés en `float` arrondi (3 décimales) : passer à `decimal` + BCMath pour une comptabilité stricte.
- Pas de réservation de stock à la saisie de commande : le contrôle définitif se fait au lancement en cuisine.
- Pas de test de concurrence multi-processus sur les verrous (le verrou est utilisé, mais non stressé en test).
- Préparations de base non imbriquées (une préparation ne peut pas en contenir une autre).
- Pas de génération automatique de bons de commande fournisseurs (uniquement des suggestions).
- Interface Twig sans framework CSS ni JS (volontairement sobre).

## Documentation

- [docs/MODELE.md](docs/MODELE.md) : diagramme du modèle et choix de conception
- [docs/DECISIONS.md](docs/DECISIONS.md) : journal des décisions et réponses aux « Questions à trancher »
- [INSTALL.md](INSTALL.md) : installation pas à pas
