# Installation

Dépôt source : [https://github.com/RoumaissaBACHA/emc-pfe-restaurant.git](https://github.com/RoumaissaBACHA/emc-pfe-restaurant.git)

## Prérequis

- **Docker Desktop** (ou Docker Engine) avec Docker Compose v2. Rien d’autre n’est nécessaire.
- Port **8080** libre (modifiable dans `compose.yaml`).

## Démarrage (une seule commande)

```bash
docker compose up --build
```

Au premier lancement le conteneur `app` :

1. attend que MySQL soit prêt (healthcheck) ;
2. applique les migrations Doctrine ;
3. charge les données de démonstration **uniquement si la base est vide** ;
4. démarre Apache sur http://localhost:8080.

Compter 2 à 5 minutes la première fois (téléchargement des images et `composer install`).

## Comptes de démonstration

Mot de passe commun (démonstration uniquement) : `Demo-2026!`

| Rôle | Email | Accès |
|---|---|---|
| Gérant | `gerant@restaurant.test` | Tout : back-office, stock, tableau de bord |
| Serveur | `serveur@restaurant.test` | Salle : prise de commande |
| Cuisine | `cuisine@restaurant.test` | Écran cuisine |

La carte publique est visible sans compte : http://localhost:8080/carte

## Lancer les tests

```bash
docker compose exec app vendor/bin/phpunit
```

Les tests utilisent la base `restaurant_test` (créée automatiquement par `docker/mysql/init.sql` au premier démarrage du volume MySQL).

## Commandes utiles

```bash
docker compose exec app php bin/console app:allergenes:sync   # synchroniser les allergènes (Open Food Facts)
docker compose exec app php bin/console doctrine:migrations:status
docker compose down -v                                         # tout réinitialiser (supprime la base)
```

Le code est copié dans l’image : après une modification, relancer `docker compose up --build`.

## Installation sans Docker (optionnel)

Prérequis : PHP ≥ 8.2 (extensions `intl`, `pdo_mysql`, `zip`), Composer 2, MySQL 8.

```bash
composer install
cp .env.example .env.local        # puis renseigner DATABASE_URL
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console app:demo:init
php -S localhost:8000 -t public
```

Pour les tests : créer la base `restaurant_test` (ou lancer `php bin/console doctrine:database:create --env=test`), puis `vendor/bin/phpunit`.

## Dépannage

| Symptôme | Cause / solution |
|---|---|
| `port is already allocated` | Un autre service utilise 8080 : changer `"8080:80"` dans `compose.yaml`. |
| `exec ... docker/entrypoint.sh: no such file or directory` | Fins de ligne CRLF : le Dockerfile les corrige ; sinon `git config core.autocrlf false` puis reconstruire. |
| `[entrypoint] Base de données indisponible` | Attendre quelques secondes puis `docker compose up` ; en cas de volume corrompu : `docker compose down -v`. |
| Les tests échouent avec « Access denied » | Le volume MySQL existait avant l’ajout de `init.sql` : `docker compose down -v` puis relancer. |
| Open Food Facts injoignable | Sans impact : le cache local est utilisé ; saisir les allergènes manuellement. |
| Page blanche / erreur 500 | `docker compose logs app` et `docker compose exec app tail -n 50 var/log/dev.log`. |

Les mots de passe de `compose.yaml` sont des valeurs **locales de démonstration** (surchargeables via `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `APP_SECRET`). Ne jamais les réutiliser en production.
