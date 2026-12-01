<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201142137 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE ctf (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(80) NOT NULL, description LONGTEXT NOT NULL, icone VARCHAR(20) DEFAULT \'reseau\' NOT NULL, agents_min INT DEFAULT 1 NOT NULL, publie_le DATETIME NOT NULL, fin_le DATETIME DEFAULT NULL, createur_id INT DEFAULT NULL, INDEX idx_ctf_publie_le (publie_le), INDEX IDX_5A52D4F473A201E5 (createur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ctf_defi (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(80) NOT NULL, categorie VARCHAR(20) NOT NULL, difficulte VARCHAR(20) DEFAULT \'facile\' NOT NULL, auteur VARCHAR(40) DEFAULT \'CyberDojo\' NOT NULL, points INT NOT NULL, enonce LONGTEXT NOT NULL, flag_hash VARCHAR(255) NOT NULL, position INT NOT NULL, ctf_id INT NOT NULL, INDEX IDX_BA1E4416B4BD2EA5 (ctf_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ctf_fichier (id INT AUTO_INCREMENT NOT NULL, nom_original VARCHAR(180) NOT NULL, nom_stocke VARCHAR(80) NOT NULL, taille INT NOT NULL, mime VARCHAR(120) NOT NULL, created_at DATETIME NOT NULL, defi_id INT NOT NULL, INDEX idx_ctf_fichier_defi (defi_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ctf_participation (id INT AUTO_INCREMENT NOT NULL, statut VARCHAR(20) NOT NULL, debute_le DATETIME NOT NULL, termine_le DATETIME DEFAULT NULL, rang INT DEFAULT NULL, points INT DEFAULT 0 NOT NULL, user_id INT NOT NULL, ctf_id INT NOT NULL, UNIQUE INDEX uniq_participation_user_ctf (user_id, ctf_id), INDEX IDX_57BD481EA76ED395 (user_id), INDEX IDX_57BD481EB4BD2EA5 (ctf_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ctf_soumission (id INT AUTO_INCREMENT NOT NULL, correct TINYINT NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, defi_id INT NOT NULL, INDEX idx_ctf_soumission_user_defi (user_id, defi_id, correct), INDEX IDX_7CE775A76ED395 (user_id), INDEX IDX_7CE77573F00F27 (defi_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE equipe (id INT AUTO_INCREMENT NOT NULL, nom VARCHAR(24) NOT NULL, code_invitation VARCHAR(12) NOT NULL, capacite INT DEFAULT 6 NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX uniq_equipe_nom (nom), UNIQUE INDEX uniq_equipe_code (code_invitation), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE equipe_membre (id INT AUTO_INCREMENT NOT NULL, role VARCHAR(20) NOT NULL, rejoint_le DATETIME NOT NULL, quitte_le DATETIME DEFAULT NULL, equipe_id INT NOT NULL, user_id INT NOT NULL, INDEX idx_equipe_membre_actif (user_id, quitte_le), INDEX IDX_FB839D816D861B89 (equipe_id), INDEX IDX_FB839D81A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE profil_ctf (id INT AUTO_INCREMENT NOT NULL, prenom VARCHAR(40) NOT NULL, nom VARCHAR(40) NOT NULL, avatar VARCHAR(20) DEFAULT \'cipher\' NOT NULL, photo VARCHAR(255) DEFAULT NULL, updated_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX uniq_profil_ctf_user (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE `user` (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, points INT DEFAULT 0 NOT NULL, UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE ctf ADD CONSTRAINT FK_5A52D4F473A201E5 FOREIGN KEY (createur_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE ctf_defi ADD CONSTRAINT FK_BA1E4416B4BD2EA5 FOREIGN KEY (ctf_id) REFERENCES ctf (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf_fichier ADD CONSTRAINT FK_F876F71273F00F27 FOREIGN KEY (defi_id) REFERENCES ctf_defi (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf_participation ADD CONSTRAINT FK_57BD481EA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf_participation ADD CONSTRAINT FK_57BD481EB4BD2EA5 FOREIGN KEY (ctf_id) REFERENCES ctf (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf_soumission ADD CONSTRAINT FK_7CE775A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf_soumission ADD CONSTRAINT FK_7CE77573F00F27 FOREIGN KEY (defi_id) REFERENCES ctf_defi (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE equipe_membre ADD CONSTRAINT FK_FB839D816D861B89 FOREIGN KEY (equipe_id) REFERENCES equipe (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE equipe_membre ADD CONSTRAINT FK_FB839D81A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE profil_ctf ADD CONSTRAINT FK_6F7F1BB9A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE ctf DROP FOREIGN KEY FK_5A52D4F473A201E5');
        $this->addSql('ALTER TABLE ctf_defi DROP FOREIGN KEY FK_BA1E4416B4BD2EA5');
        $this->addSql('ALTER TABLE ctf_fichier DROP FOREIGN KEY FK_F876F71273F00F27');
        $this->addSql('ALTER TABLE ctf_participation DROP FOREIGN KEY FK_57BD481EA76ED395');
        $this->addSql('ALTER TABLE ctf_participation DROP FOREIGN KEY FK_57BD481EB4BD2EA5');
        $this->addSql('ALTER TABLE ctf_soumission DROP FOREIGN KEY FK_7CE775A76ED395');
        $this->addSql('ALTER TABLE ctf_soumission DROP FOREIGN KEY FK_7CE77573F00F27');
        $this->addSql('ALTER TABLE equipe_membre DROP FOREIGN KEY FK_FB839D816D861B89');
        $this->addSql('ALTER TABLE equipe_membre DROP FOREIGN KEY FK_FB839D81A76ED395');
        $this->addSql('ALTER TABLE profil_ctf DROP FOREIGN KEY FK_6F7F1BB9A76ED395');
        $this->addSql('DROP TABLE ctf');
        $this->addSql('DROP TABLE ctf_defi');
        $this->addSql('DROP TABLE ctf_fichier');
        $this->addSql('DROP TABLE ctf_participation');
        $this->addSql('DROP TABLE ctf_soumission');
        $this->addSql('DROP TABLE equipe');
        $this->addSql('DROP TABLE equipe_membre');
        $this->addSql('DROP TABLE profil_ctf');
        $this->addSql('DROP TABLE `user`');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
