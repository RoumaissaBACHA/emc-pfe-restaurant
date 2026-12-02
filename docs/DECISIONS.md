# Journal des décisions

> Journal tenu au fil du projet. Les entrées sont datées ; les dates des jours précédents sont à compléter avec vos propres notes si vous aviez commencé plus tôt.

## 2026-12-01

### D1 : Choix du sujet et périmètre
Sujet n°2 (restaurant). Il combine un modèle relationnel riche (recettes, préparations, stocks) et des règles métier testables (transactions, verrous, unités), ce qui permet de démontrer solidité plutôt que quantité d’écrans. Priorité : modèle → règles/tests → rôles et écrans → Open Food Facts → Docker.

### D2 : Unité de base et conversions
Tout stock est exprimé en `g`, `ml` ou `piece`. Les unités de saisie sont converties par l’enum `Unite`, qui rejette les familles incompatibles. *Hypothèse :* pas de conversion masse ↔ volume (nécessiterait une densité par ingrédient).

### D3 : Représentation des nombres
Quantités et prix en `float` arrondi (3 décimales pour les quantités, 4 à 6 pour les coûts unitaires) avec une tolérance de comparaison de 0,0005. Compromis assumé pour la lisibilité du code ; piste d’amélioration : `decimal` + BCMath.

### D4 : Quand le stock est-il décrémenté ?
*Hypothèse :* au passage « en préparation » (lancement en cuisine), pas à la saisie ni au service. Les ingrédients sont physiquement consommés à ce moment ; c’est aussi là que le coût est figé. À la saisie, le plat est seulement vérifié « commandable » (pas de réservation de stock).

### D5 : Monnaie et TVA
Prix en MAD, TTC ; marges calculées sur le prix HT avec une TVA de restauration de 10 % (`Plat::TAUX_TVA`).

### D6 : Préparations de base
Une préparation a un rendement ; un plat en consomme une quantité, répartie au prorata sur ses ingrédients. Pas de préparations imbriquées (simplicité).

### D7 : Disponibilité des plats
`Plat.disponible` est recalculé par `StockManager` après chaque mouvement de stock et après modification d’une recette. À la commande, la disponibilité est aussi recalculée en direct.

### D8 : Rôles
`ROLE_SERVEUR`, `ROLE_CUISINE`, `ROLE_GERANT`, avec hiérarchie (le gérant hérite des deux autres). Carte publique sans authentification.

### D9 : Open Food Facts
Appel par EAN avec timeout court. Cache local sur le produit pour fonctionner hors-ligne. Une erreur API n’efface jamais un cache existant. Une saisie manuelle est prioritaire (écrasement possible uniquement sur demande explicite).

## Réponses aux « Questions à trancher »

### Q1. Le coût d’un plat déjà servi change-t-il si le prix d’achat d’un ingrédient évolue ?
**Non.** Au moment où le stock est consommé, le coût matière total de la ligne est figé dans `LigneCommande.coutMatiere` (somme des quantités × coût moyen pondéré de l’ingrédient à cet instant). Un achat ultérieur à un autre prix ne modifie que le CUMP de l’ingrédient, donc le coût des **futurs** services et la marge **théorique** affichée. Justification : la marge d’un service passé est un fait comptable ; la recalculer rétroactivement fausserait l’historique et le tableau de bord. Le tableau de bord distingue marge théorique (coût courant) et marge réelle (coûts figés). Test : `testLeCoutFigeNeChangePasQuandLePrixDAchatEvolue`.

### Q2. Comment enregistrer les pertes (casse, péremption, erreur en cuisine) ?
Comme un **mouvement de stock de type `perte`** (quantité négative), avec un **motif** (enum `MotifPerte` : casse, péremption, erreur en cuisine, autre), un commentaire libre, l’utilisateur, et une valorisation au coût moyen du moment. Une perte ne peut pas dépasser le stock (même règle que partout). Justification : la perte reste dans le journal unique des mouvements (auditable, valorisable), sans fausser le coût matière des plats servis. Une erreur en cuisine se déclare comme perte des ingrédients concernés ; une ligne déjà lancée ne peut plus être annulée (statut terminal logique). Test : `testPerteEnregistreeAvecMotif`.

### Q3. Un menu « entrée + plat + dessert au choix » est-il un plat comme les autres ?
**Non, c’est une entité distincte** (`Menu` → `MenuEtape` → plats au choix) : il n’a pas de recette propre, seuls les plats choisis consomment du stock. À la commande il est éclaté en une ligne par plat choisi, et son prix est réparti au prorata des prix carte (arrondi corrigé sur la dernière ligne pour retomber exactement sur le prix du menu). Conséquences : stock, coût, marge et classement des ventes restent corrects **par plat** ; le menu est « disponible » si chaque étape a au moins un plat commandable. Test : `testMenuAuChoixCreeUneLignePareEtapeEtRepartitLePrix`.

### Q4. Le stock d’un ingrédient peut-il devenir négatif ?
**Non, jamais.** Trois protections : (1) vérification applicative avant toute sortie (consommation, perte) avec refus explicite ; (2) verrou `PESSIMISTIC_WRITE` (`SELECT … FOR UPDATE`) dans une transaction, ingrédients verrouillés dans l’ordre des ids pour éviter les deadlocks, et tout-ou-rien sur l’ensemble des ingrédients d’un plat ; (3) contrainte `CHECK (stock_actuel >= 0)` en base (MySQL ≥ 8.0.16). Si le stock réel diffère du théorique (oubli de saisie, vol…), l’inventaire physique réaligne le stock et trace l’écart. Un plat dont un ingrédient manque est automatiquement indisponible. Tests : `testStockInsuffisantRefuseEtRienNEstModifie`, `testLeStockPeutAtteindreZeroMaisJamaisEtreNegatif`.

### Q5. Que faire quand l’information allergène est absente ou incohérente ?
Principe : **ne jamais afficher « sans allergène » par défaut.**
- *Absente* (produit sans code-barres, produit introuvable, fiche OFF vide, API en panne) : statut `inconnu`. Le plat affiche « Information allergènes incomplète, demandez au serveur » et le gérant voit quels ingrédients posent problème. Le gérant peut saisir les allergènes à la main (statut `manuel`, prioritaire ; liste vide = « aucun » confirmé).
- *Incohérente* (le texte des ingrédients évoque du lait ou du gluten alors que les tags ne le déclarent pas) : statut `incoherent`, **principe de précaution** : on retient l’union des allergènes déclarés et détectés, et le produit est signalé « à vérifier ».
- *Erreur réseau/API* : le cache précédent est conservé (jamais effacé), le message de l’erreur est affiché.
Tests : `AllergeneResolverTest`, `OpenFoodFactsServiceTest`.
