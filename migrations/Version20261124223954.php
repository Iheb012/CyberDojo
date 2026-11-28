<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261124223954 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE badge (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, description LONGTEXT NOT NULL, image VARCHAR(255) DEFAULT NULL, condition_type VARCHAR(30) NOT NULL, seuil_points INT DEFAULT NULL, cree_le DATETIME NOT NULL, UNIQUE INDEX UNIQ_FEF0481D6C6E55B5 (nom), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE badge_utilisateur (id INT AUTO_INCREMENT NOT NULL, obtenu_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, badge_id INT NOT NULL, UNIQUE INDEX uniq_badge_user (utilisateur_id, badge_id), INDEX IDX_F3E55164FB88E14F (utilisateur_id), INDEX IDX_F3E55164F7A2C2FC (badge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE challenge (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(160) NOT NULL, slug VARCHAR(180) NOT NULL, description_courte VARCHAR(280) NOT NULL, enonce LONGTEXT NOT NULL, categorie VARCHAR(40) NOT NULL, difficulte VARCHAR(20) NOT NULL, points INT NOT NULL, flag_hash VARCHAR(255) NOT NULL, indice LONGTEXT DEFAULT NULL, cout_indice INT NOT NULL, fichier VARCHAR(255) DEFAULT NULL, fichier_nom_original VARCHAR(255) DEFAULT NULL, salle VARCHAR(40) DEFAULT NULL, type_objet VARCHAR(20) DEFAULT NULL, pos_x INT DEFAULT NULL, pos_y INT DEFAULT NULL, actif TINYINT NOT NULL, cree_le DATETIME NOT NULL, modifie_le DATETIME NOT NULL, prerequis_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_D7098951989D9B62 (slug), INDEX IDX_D7098951ED196790 (prerequis_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE defi_semaine (id INT AUTO_INCREMENT NOT NULL, debut DATETIME NOT NULL, fin DATETIME NOT NULL, challenge_id INT NOT NULL, INDEX IDX_371C5D5498A21AC6 (challenge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE indice_debloque (id INT AUTO_INCREMENT NOT NULL, points_depenses INT NOT NULL, debloque_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, challenge_id INT NOT NULL, UNIQUE INDEX uniq_indice_user_challenge (utilisateur_id, challenge_id), INDEX IDX_414CD871FB88E14F (utilisateur_id), INDEX IDX_414CD87198A21AC6 (challenge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE premier_sang (id INT AUTO_INCREMENT NOT NULL, obtenu_le DATETIME NOT NULL, challenge_id INT NOT NULL, utilisateur_id INT NOT NULL, UNIQUE INDEX UNIQ_918735DB98A21AC6 (challenge_id), INDEX IDX_918735DBFB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE progression_joueur (id INT AUTO_INCREMENT NOT NULL, points INT NOT NULL, modifie_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, UNIQUE INDEX UNIQ_AEC19ED8FB88E14F (utilisateur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE resolution (id INT AUTO_INCREMENT NOT NULL, points_attribues INT NOT NULL, resolue_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, challenge_id INT NOT NULL, UNIQUE INDEX uniq_resolution_user_challenge (utilisateur_id, challenge_id), INDEX IDX_FDD30F8AFB88E14F (utilisateur_id), INDEX IDX_FDD30F8A98A21AC6 (challenge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE soumission (id INT AUTO_INCREMENT NOT NULL, correcte TINYINT NOT NULL, flag_incorrect VARCHAR(100) DEFAULT NULL, points_attribues INT NOT NULL, annulee TINYINT NOT NULL, creee_le DATETIME NOT NULL, utilisateur_id INT NOT NULL, challenge_id INT NOT NULL, INDEX idx_soumission_user_challenge (utilisateur_id, challenge_id), INDEX IDX_9495AA2EFB88E14F (utilisateur_id), INDEX IDX_9495AA2E98A21AC6 (challenge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, pseudo VARCHAR(40) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, avatar VARCHAR(255) DEFAULT NULL, UNIQUE INDEX uniq_user_email (email), UNIQUE INDEX uniq_user_pseudo (pseudo), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE badge_utilisateur ADD CONSTRAINT FK_F3E55164FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE badge_utilisateur ADD CONSTRAINT FK_F3E55164F7A2C2FC FOREIGN KEY (badge_id) REFERENCES badge (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE challenge ADD CONSTRAINT FK_D7098951ED196790 FOREIGN KEY (prerequis_id) REFERENCES challenge (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE defi_semaine ADD CONSTRAINT FK_371C5D5498A21AC6 FOREIGN KEY (challenge_id) REFERENCES challenge (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE indice_debloque ADD CONSTRAINT FK_414CD871FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE indice_debloque ADD CONSTRAINT FK_414CD87198A21AC6 FOREIGN KEY (challenge_id) REFERENCES challenge (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE premier_sang ADD CONSTRAINT FK_918735DB98A21AC6 FOREIGN KEY (challenge_id) REFERENCES challenge (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE premier_sang ADD CONSTRAINT FK_918735DBFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE progression_joueur ADD CONSTRAINT FK_AEC19ED8FB88E14F FOREIGN KEY (utilisateur_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE resolution ADD CONSTRAINT FK_FDD30F8AFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE resolution ADD CONSTRAINT FK_FDD30F8A98A21AC6 FOREIGN KEY (challenge_id) REFERENCES challenge (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE soumission ADD CONSTRAINT FK_9495AA2EFB88E14F FOREIGN KEY (utilisateur_id) REFERENCES users (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE soumission ADD CONSTRAINT FK_9495AA2E98A21AC6 FOREIGN KEY (challenge_id) REFERENCES challenge (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE badge_utilisateur DROP FOREIGN KEY FK_F3E55164FB88E14F');
        $this->addSql('ALTER TABLE badge_utilisateur DROP FOREIGN KEY FK_F3E55164F7A2C2FC');
        $this->addSql('ALTER TABLE challenge DROP FOREIGN KEY FK_D7098951ED196790');
        $this->addSql('ALTER TABLE defi_semaine DROP FOREIGN KEY FK_371C5D5498A21AC6');
        $this->addSql('ALTER TABLE indice_debloque DROP FOREIGN KEY FK_414CD871FB88E14F');
        $this->addSql('ALTER TABLE indice_debloque DROP FOREIGN KEY FK_414CD87198A21AC6');
        $this->addSql('ALTER TABLE premier_sang DROP FOREIGN KEY FK_918735DB98A21AC6');
        $this->addSql('ALTER TABLE premier_sang DROP FOREIGN KEY FK_918735DBFB88E14F');
        $this->addSql('ALTER TABLE progression_joueur DROP FOREIGN KEY FK_AEC19ED8FB88E14F');
        $this->addSql('ALTER TABLE resolution DROP FOREIGN KEY FK_FDD30F8AFB88E14F');
        $this->addSql('ALTER TABLE resolution DROP FOREIGN KEY FK_FDD30F8A98A21AC6');
        $this->addSql('ALTER TABLE soumission DROP FOREIGN KEY FK_9495AA2EFB88E14F');
        $this->addSql('ALTER TABLE soumission DROP FOREIGN KEY FK_9495AA2E98A21AC6');
        $this->addSql('DROP TABLE badge');
        $this->addSql('DROP TABLE badge_utilisateur');
        $this->addSql('DROP TABLE challenge');
        $this->addSql('DROP TABLE defi_semaine');
        $this->addSql('DROP TABLE indice_debloque');
        $this->addSql('DROP TABLE premier_sang');
        $this->addSql('DROP TABLE progression_joueur');
        $this->addSql('DROP TABLE resolution');
        $this->addSql('DROP TABLE soumission');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
