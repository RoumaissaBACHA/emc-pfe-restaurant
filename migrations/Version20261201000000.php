<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Schéma initial MySQL 8 (le CHECK garantit en base qu’un stock n’est jamais négatif). */
final class Version20261201000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Schéma initial : carte, recettes, stocks, achats, commandes, utilisateurs';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $opt = 'DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB';

        $this->addSql("CREATE TABLE utilisateur (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, nom VARCHAR(100) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, UNIQUE INDEX UNIQ_UTILISATEUR_EMAIL (email), PRIMARY KEY (id)) $opt");

        $this->addSql("CREATE TABLE ingredient (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, unite_base VARCHAR(10) NOT NULL, stock_actuel DOUBLE PRECISION NOT NULL, seuil_alerte DOUBLE PRECISION NOT NULL, stock_cible DOUBLE PRECISION NOT NULL, cout_moyen_unitaire DOUBLE PRECISION NOT NULL, UNIQUE INDEX UNIQ_INGREDIENT_NOM (nom), PRIMARY KEY (id), CONSTRAINT chk_ingredient_stock_positif CHECK (stock_actuel >= 0)) $opt");

        $this->addSql("CREATE TABLE fournisseur (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, contact VARCHAR(120) DEFAULT NULL, email VARCHAR(180) DEFAULT NULL, telephone VARCHAR(30) DEFAULT NULL, delai_livraison_jours INT NOT NULL, PRIMARY KEY (id)) $opt");

        $this->addSql("CREATE TABLE produit_fournisseur (id INT AUTO_INCREMENT NOT NULL, ingredient_id INT NOT NULL, fournisseur_id INT NOT NULL, designation VARCHAR(160) NOT NULL, code_barres VARCHAR(14) DEFAULT NULL, conditionnement_quantite DOUBLE PRECISION NOT NULL, conditionnement_unite VARCHAR(10) NOT NULL, prix_achat DOUBLE PRECISION NOT NULL, allergenes JSON NOT NULL, statut_allergenes VARCHAR(12) NOT NULL, source_allergenes VARCHAR(20) DEFAULT NULL, allergenes_maj_at DATETIME DEFAULT NULL, off_nom VARCHAR(255) DEFAULT NULL, off_message VARCHAR(255) DEFAULT NULL, INDEX IDX_PF_INGREDIENT (ingredient_id), INDEX IDX_PF_FOURNISSEUR (fournisseur_id), PRIMARY KEY (id), CONSTRAINT FK_PF_INGREDIENT FOREIGN KEY (ingredient_id) REFERENCES ingredient (id) ON DELETE CASCADE, CONSTRAINT FK_PF_FOURNISSEUR FOREIGN KEY (fournisseur_id) REFERENCES fournisseur (id) ON DELETE CASCADE) $opt");

        $this->addSql("CREATE TABLE preparation (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, rendement_quantite DOUBLE PRECISION NOT NULL, rendement_unite VARCHAR(10) NOT NULL, UNIQUE INDEX UNIQ_PREPARATION_NOM (nom), PRIMARY KEY (id)) $opt");

        $this->addSql("CREATE TABLE preparation_ingredient (id INT AUTO_INCREMENT NOT NULL, preparation_id INT NOT NULL, ingredient_id INT NOT NULL, quantite DOUBLE PRECISION NOT NULL, unite VARCHAR(10) NOT NULL, INDEX IDX_PI_PREPARATION (preparation_id), INDEX IDX_PI_INGREDIENT (ingredient_id), PRIMARY KEY (id), CONSTRAINT FK_PI_PREPARATION FOREIGN KEY (preparation_id) REFERENCES preparation (id) ON DELETE CASCADE, CONSTRAINT FK_PI_INGREDIENT FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)) $opt");

        $this->addSql("CREATE TABLE plat (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(140) NOT NULL, description LONGTEXT DEFAULT NULL, categorie VARCHAR(12) NOT NULL, prix_vente DOUBLE PRECISION NOT NULL, actif TINYINT(1) NOT NULL, disponible TINYINT(1) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) $opt");

        $this->addSql("CREATE TABLE plat_ingredient (id INT AUTO_INCREMENT NOT NULL, plat_id INT NOT NULL, ingredient_id INT NOT NULL, quantite DOUBLE PRECISION NOT NULL, unite VARCHAR(10) NOT NULL, INDEX IDX_PLI_PLAT (plat_id), INDEX IDX_PLI_INGREDIENT (ingredient_id), PRIMARY KEY (id), CONSTRAINT FK_PLI_PLAT FOREIGN KEY (plat_id) REFERENCES plat (id) ON DELETE CASCADE, CONSTRAINT FK_PLI_INGREDIENT FOREIGN KEY (ingredient_id) REFERENCES ingredient (id)) $opt");

        $this->addSql("CREATE TABLE plat_preparation (id INT AUTO_INCREMENT NOT NULL, plat_id INT NOT NULL, preparation_id INT NOT NULL, quantite DOUBLE PRECISION NOT NULL, unite VARCHAR(10) NOT NULL, INDEX IDX_PLP_PLAT (plat_id), INDEX IDX_PLP_PREPARATION (preparation_id), PRIMARY KEY (id), CONSTRAINT FK_PLP_PLAT FOREIGN KEY (plat_id) REFERENCES plat (id) ON DELETE CASCADE, CONSTRAINT FK_PLP_PREPARATION FOREIGN KEY (preparation_id) REFERENCES preparation (id)) $opt");

        $this->addSql("CREATE TABLE menu (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(140) NOT NULL, description LONGTEXT DEFAULT NULL, prix DOUBLE PRECISION NOT NULL, actif TINYINT(1) NOT NULL, PRIMARY KEY (id)) $opt");

        $this->addSql("CREATE TABLE menu_etape (id INT AUTO_INCREMENT NOT NULL, menu_id INT NOT NULL, nom VARCHAR(80) NOT NULL, ordre INT NOT NULL, INDEX IDX_ME_MENU (menu_id), PRIMARY KEY (id), CONSTRAINT FK_ME_MENU FOREIGN KEY (menu_id) REFERENCES menu (id) ON DELETE CASCADE) $opt");

        $this->addSql("CREATE TABLE menu_etape_plat (menu_etape_id INT NOT NULL, plat_id INT NOT NULL, INDEX IDX_MEP_ETAPE (menu_etape_id), INDEX IDX_MEP_PLAT (plat_id), PRIMARY KEY (menu_etape_id, plat_id), CONSTRAINT FK_MEP_ETAPE FOREIGN KEY (menu_etape_id) REFERENCES menu_etape (id) ON DELETE CASCADE, CONSTRAINT FK_MEP_PLAT FOREIGN KEY (plat_id) REFERENCES plat (id) ON DELETE CASCADE) $opt");

        $this->addSql("CREATE TABLE commande (id INT AUTO_INCREMENT NOT NULL, serveur_id INT DEFAULT NULL, numero_table VARCHAR(20) NOT NULL, couverts INT NOT NULL, statut VARCHAR(12) NOT NULL, created_at DATETIME NOT NULL, closed_at DATETIME DEFAULT NULL, INDEX IDX_COMMANDE_SERVEUR (serveur_id), PRIMARY KEY (id), CONSTRAINT FK_COMMANDE_SERVEUR FOREIGN KEY (serveur_id) REFERENCES utilisateur (id) ON DELETE SET NULL) $opt");

        $this->addSql("CREATE TABLE ligne_commande (id INT AUTO_INCREMENT NOT NULL, commande_id INT NOT NULL, plat_id INT NOT NULL, menu_id INT DEFAULT NULL, quantite INT NOT NULL, statut VARCHAR(15) NOT NULL, prix_unitaire_ttc DOUBLE PRECISION NOT NULL, cout_matiere DOUBLE PRECISION DEFAULT NULL, menu_libelle VARCHAR(200) DEFAULT NULL, commentaire VARCHAR(255) DEFAULT NULL, stock_consomme TINYINT(1) NOT NULL, consomme_at DATETIME DEFAULT NULL, updated_at DATETIME NOT NULL, INDEX IDX_LC_COMMANDE (commande_id), INDEX IDX_LC_PLAT (plat_id), INDEX IDX_LC_MENU (menu_id), PRIMARY KEY (id), CONSTRAINT FK_LC_COMMANDE FOREIGN KEY (commande_id) REFERENCES commande (id) ON DELETE CASCADE, CONSTRAINT FK_LC_PLAT FOREIGN KEY (plat_id) REFERENCES plat (id), CONSTRAINT FK_LC_MENU FOREIGN KEY (menu_id) REFERENCES menu (id) ON DELETE SET NULL) $opt");

        $this->addSql("CREATE TABLE mouvement_stock (id INT AUTO_INCREMENT NOT NULL, ingredient_id INT NOT NULL, ligne_commande_id INT DEFAULT NULL, produit_id INT DEFAULT NULL, utilisateur_id INT DEFAULT NULL, type VARCHAR(15) NOT NULL, quantite DOUBLE PRECISION NOT NULL, stock_apres DOUBLE PRECISION NOT NULL, cout_unitaire DOUBLE PRECISION NOT NULL, motif VARCHAR(20) DEFAULT NULL, commentaire VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL, INDEX idx_mvt_ingredient_date (ingredient_id, created_at), INDEX IDX_MVT_LIGNE (ligne_commande_id), INDEX IDX_MVT_PRODUIT (produit_id), INDEX IDX_MVT_UTILISATEUR (utilisateur_id), PRIMARY KEY (id), CONSTRAINT FK_MVT_INGREDIENT FOREIGN KEY (ingredient_id) REFERENCES ingredient (id), CONSTRAINT FK_MVT_LIGNE FOREIGN KEY (ligne_commande_id) REFERENCES ligne_commande (id) ON DELETE SET NULL, CONSTRAINT FK_MVT_PRODUIT FOREIGN KEY (produit_id) REFERENCES produit_fournisseur (id) ON DELETE SET NULL, CONSTRAINT FK_MVT_UTILISATEUR FOREIGN KEY (utilisateur_id) REFERENCES utilisateur (id) ON DELETE SET NULL) $opt");
    }

    public function down(Schema $schema): void
    {
        foreach ([
            'mouvement_stock', 'ligne_commande', 'commande', 'menu_etape_plat', 'menu_etape', 'menu',
            'plat_preparation', 'plat_ingredient', 'plat', 'preparation_ingredient', 'preparation',
            'produit_fournisseur', 'fournisseur', 'ingredient', 'utilisateur',
        ] as $table) {
            $this->addSql('DROP TABLE '.$table);
        }
    }
}
