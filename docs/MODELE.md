# Modèle de données

```mermaid
erDiagram
    UTILISATEUR ||--o{ COMMANDE : "sert"
    UTILISATEUR ||--o{ MOUVEMENT_STOCK : "enregistre"
    COMMANDE ||--|{ LIGNE_COMMANDE : "contient"
    PLAT ||--o{ LIGNE_COMMANDE : "est commandé"
    MENU ||--o{ LIGNE_COMMANDE : "origine (optionnel)"
    MENU ||--|{ MENU_ETAPE : "se compose de"
    MENU_ETAPE }o--o{ PLAT : "propose au choix"
    PLAT ||--o{ PLAT_INGREDIENT : "recette"
    PLAT ||--o{ PLAT_PREPARATION : "recette"
    INGREDIENT ||--o{ PLAT_INGREDIENT : "utilisé dans"
    PREPARATION ||--o{ PLAT_PREPARATION : "utilisée dans"
    PREPARATION ||--|{ PREPARATION_INGREDIENT : "recette"
    INGREDIENT ||--o{ PREPARATION_INGREDIENT : "utilisé dans"
    INGREDIENT ||--o{ PRODUIT_FOURNISSEUR : "acheté sous forme de"
    FOURNISSEUR ||--o{ PRODUIT_FOURNISSEUR : "propose"
    INGREDIENT ||--o{ MOUVEMENT_STOCK : "historise"
    LIGNE_COMMANDE ||--o{ MOUVEMENT_STOCK : "consomme"
    PRODUIT_FOURNISSEUR ||--o{ MOUVEMENT_STOCK : "achat"

    UTILISATEUR {
        int id PK
        string email UK
        string nom
        json roles
        string password
    }
    INGREDIENT {
        int id PK
        string nom UK
        enum unite_base "g ml piece"
        float stock_actuel "CHECK >= 0"
        float seuil_alerte
        float stock_cible
        float cout_moyen_unitaire "CUMP"
    }
    FOURNISSEUR {
        int id PK
        string nom
        string contact
        string email
        string telephone
        int delai_livraison_jours
    }
    PRODUIT_FOURNISSEUR {
        int id PK
        int ingredient_id FK
        int fournisseur_id FK
        string designation
        string code_barres "EAN"
        float conditionnement_quantite
        enum conditionnement_unite
        float prix_achat
        json allergenes "cache OFF / manuel"
        enum statut_allergenes "inconnu confirme manuel incoherent"
        string source_allergenes
        datetime allergenes_maj_at
    }
    MOUVEMENT_STOCK {
        int id PK
        int ingredient_id FK
        enum type "achat consommation perte inventaire"
        float quantite "signée, unité de base"
        float stock_apres
        float cout_unitaire
        enum motif "casse peremption erreur_cuisine autre"
        datetime created_at
    }
    PREPARATION {
        int id PK
        string nom UK
        float rendement_quantite
        enum rendement_unite
    }
    PREPARATION_INGREDIENT {
        int id PK
        float quantite
        enum unite
    }
    PLAT {
        int id PK
        string nom
        enum categorie
        float prix_vente "TTC"
        bool actif "à la carte"
        bool disponible "calculé"
    }
    PLAT_INGREDIENT {
        int id PK
        float quantite
        enum unite
    }
    PLAT_PREPARATION {
        int id PK
        float quantite
        enum unite
    }
    MENU {
        int id PK
        string nom
        float prix "TTC"
        bool actif
    }
    MENU_ETAPE {
        int id PK
        string nom
        int ordre
    }
    COMMANDE {
        int id PK
        string numero_table
        int couverts
        enum statut "ouverte envoyee terminee annulee"
        datetime created_at
        datetime closed_at
    }
    LIGNE_COMMANDE {
        int id PK
        int quantite
        enum statut "en_attente en_preparation prete servie annulee"
        float prix_unitaire_ttc "figé"
        float cout_matiere "figé à la consommation"
        bool stock_consomme
        string menu_libelle
    }
```

## Choix de conception

1. **Unité de base unique par ingrédient (`g`, `ml`, `piece`).** Tout le stock et tous les calculs sont dans cette unité. Les saisies (kg, cl, l…) sont converties à l’entrée par l’enum `Unite`, qui refuse les familles incompatibles (`UniteIncompatibleException`). Aucune conversion « à la volée » ailleurs dans le code.
2. **Ingrédient ≠ produit acheté.** `Ingredient` est ce que la recette consomme ; `ProduitFournisseur` est la référence commerciale (conditionnement, prix, EAN, allergènes). Plusieurs produits/fournisseurs par ingrédient ; le niveau 4 s’accroche naturellement au produit.
3. **Préparations de base non stockées.** `Preparation` a un rendement ; un plat en utilise une quantité. La consommation est décomposée au prorata dans `RecetteService::besoins()` : un seul calcul sert la décrémentation, le coût, la disponibilité et les allergènes.
4. **Journal `MouvementStock` immuable** (quantité signée, stock après, coût unitaire). Le stock courant est une valeur dénormalisée pour la rapidité et le verrouillage, tracée par le journal.
5. **Coût moyen pondéré (CUMP)** sur l’ingrédient, recalculé à chaque achat.
6. **Coût matière et prix figés sur `LigneCommande`** à la consommation du stock : l’historique des marges ne dépend plus des prix d’achat futurs.
7. **Menu = entité distincte** (`Menu` → `MenuEtape` → plats au choix). À la commande il est « éclaté » en une ligne par plat choisi, avec le prix du menu réparti au prorata du prix carte : stock, coût et marge restent calculés par plat.
8. **`Plat.actif` (choix du gérant) et `Plat.disponible` (calculé selon les stocks)** sont deux notions séparées.
9. **Sécurité des stocks à trois niveaux** : vérification applicative, verrou `PESSIMISTIC_WRITE` dans une transaction (ids triés), contrainte `CHECK (stock_actuel >= 0)` en base.
10. **Allergènes** : enum des 14 allergènes réglementaires ; cache JSON sur `ProduitFournisseur` avec statut de fiabilité (`inconnu`, `confirme`, `manuel`, `incoherent`) ; résolution par union dans `AllergeneResolver`.
