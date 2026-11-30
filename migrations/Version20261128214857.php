<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261128214857 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE attribution_badge (id INT AUTO_INCREMENT NOT NULL, attribue_le DATETIME NOT NULL, badge_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_6B8A1449F7A2C2FC (badge_id), INDEX IDX_6B8A1449A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE badge (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(120) NOT NULL, description VARCHAR(255) NOT NULL, image VARCHAR(255) DEFAULT NULL, points_requis INT NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE category (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE challenge (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, enonce LONGTEXT NOT NULL, difficulte VARCHAR(60) NOT NULL, points INT NOT NULL, flag_hash VARCHAR(255) NOT NULL, fichier_joint VARCHAR(255) DEFAULT NULL, actif TINYINT NOT NULL, indice LONGTEXT DEFAULT NULL, cout_indice INT NOT NULL, type_objet VARCHAR(20) NOT NULL, pos_x INT DEFAULT NULL, pos_y INT DEFAULT NULL, slot VARCHAR(100) DEFAULT NULL, salle VARCHAR(50) DEFAULT NULL, duree_secondes INT NOT NULL, prerequis_id INT DEFAULT NULL, module_id INT DEFAULT NULL, INDEX IDX_D7098951ED196790 (prerequis_id), INDEX IDX_D7098951AFC2B591 (module_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE course (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(120) NOT NULL, description LONGTEXT DEFAULT NULL, niveau VARCHAR(255) NOT NULL, image VARCHAR(255) DEFAULT NULL, publie TINYINT NOT NULL, created_at DATETIME NOT NULL, category_id INT NOT NULL, INDEX IDX_169E6FB912469DE2 (category_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE module (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, salle VARCHAR(50) DEFAULT NULL, pos_x INT DEFAULT NULL, pos_y INT DEFAULT NULL, slot VARCHAR(100) DEFAULT NULL, contenu LONGTEXT DEFAULT NULL, ordre INT DEFAULT 0 NOT NULL, fichier_pdf VARCHAR(255) DEFAULT NULL, course_id INT DEFAULT NULL, INDEX IDX_C242628591CC992 (course_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE soumission (id INT AUTO_INCREMENT NOT NULL, flag_soumis VARCHAR(255) DEFAULT NULL, correct TINYINT NOT NULL, temps_passe INT DEFAULT NULL, created_at DATETIME NOT NULL, challenge_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_9495AA2E98A21AC6 (challenge_id), INDEX IDX_9495AA2EA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, points INT DEFAULT 0 NOT NULL, google_id VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_8D93D64976F5C865 (google_id), UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE attribution_badge ADD CONSTRAINT FK_6B8A1449F7A2C2FC FOREIGN KEY (badge_id) REFERENCES badge (id)');
        $this->addSql('ALTER TABLE attribution_badge ADD CONSTRAINT FK_6B8A1449A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE challenge ADD CONSTRAINT FK_D7098951ED196790 FOREIGN KEY (prerequis_id) REFERENCES challenge (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE challenge ADD CONSTRAINT FK_D7098951AFC2B591 FOREIGN KEY (module_id) REFERENCES module (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE course ADD CONSTRAINT FK_169E6FB912469DE2 FOREIGN KEY (category_id) REFERENCES category (id)');
        $this->addSql('ALTER TABLE module ADD CONSTRAINT FK_C242628591CC992 FOREIGN KEY (course_id) REFERENCES course (id)');
        $this->addSql('ALTER TABLE soumission ADD CONSTRAINT FK_9495AA2E98A21AC6 FOREIGN KEY (challenge_id) REFERENCES challenge (id)');
        $this->addSql('ALTER TABLE soumission ADD CONSTRAINT FK_9495AA2EA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE attribution_badge DROP FOREIGN KEY FK_6B8A1449F7A2C2FC');
        $this->addSql('ALTER TABLE attribution_badge DROP FOREIGN KEY FK_6B8A1449A76ED395');
        $this->addSql('ALTER TABLE challenge DROP FOREIGN KEY FK_D7098951ED196790');
        $this->addSql('ALTER TABLE challenge DROP FOREIGN KEY FK_D7098951AFC2B591');
        $this->addSql('ALTER TABLE course DROP FOREIGN KEY FK_169E6FB912469DE2');
        $this->addSql('ALTER TABLE module DROP FOREIGN KEY FK_C242628591CC992');
        $this->addSql('ALTER TABLE soumission DROP FOREIGN KEY FK_9495AA2E98A21AC6');
        $this->addSql('ALTER TABLE soumission DROP FOREIGN KEY FK_9495AA2EA76ED395');
        $this->addSql('DROP TABLE attribution_badge');
        $this->addSql('DROP TABLE badge');
        $this->addSql('DROP TABLE category');
        $this->addSql('DROP TABLE challenge');
        $this->addSql('DROP TABLE course');
        $this->addSql('DROP TABLE module');
        $this->addSql('DROP TABLE soumission');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
