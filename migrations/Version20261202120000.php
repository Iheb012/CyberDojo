<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * CTF : poste (ordinateur 1-4) par participation, début de CTF, annonces, signalements et feedbacks.
 */
final class Version20261202120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'CTF: poste, debut_le, annonces, signalements, feedbacks';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE ctf_annonce (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(120) NOT NULL, contenu LONGTEXT NOT NULL, created_at DATETIME NOT NULL, auteur_id INT DEFAULT NULL, INDEX idx_ctf_annonce_created (created_at), INDEX IDX_955531E860BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ctf_signalement (id INT AUTO_INCREMENT NOT NULL, motif VARCHAR(20) NOT NULL, description LONGTEXT NOT NULL, statut VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, auteur_id INT NOT NULL, cible_id INT NOT NULL, ctf_id INT DEFAULT NULL, INDEX idx_ctf_signalement_statut (statut, created_at), INDEX IDX_898302560BB6FE6 (auteur_id), INDEX IDX_8983025A96E5E09 (cible_id), INDEX IDX_8983025B4BD2EA5 (ctf_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE ctf_feedback (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(20) NOT NULL, note SMALLINT NOT NULL, message LONGTEXT NOT NULL, created_at DATETIME NOT NULL, auteur_id INT NOT NULL, INDEX idx_ctf_feedback_created (created_at), INDEX IDX_ACFB384760BB6FE6 (auteur_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE ctf_annonce ADD CONSTRAINT FK_955531E860BB6FE6 FOREIGN KEY (auteur_id) REFERENCES `user` (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE ctf_signalement ADD CONSTRAINT FK_898302560BB6FE6 FOREIGN KEY (auteur_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf_signalement ADD CONSTRAINT FK_8983025A96E5E09 FOREIGN KEY (cible_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf_signalement ADD CONSTRAINT FK_8983025B4BD2EA5 FOREIGN KEY (ctf_id) REFERENCES ctf (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE ctf_feedback ADD CONSTRAINT FK_ACFB384760BB6FE6 FOREIGN KEY (auteur_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE ctf ADD debut_le DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE ctf_participation ADD poste SMALLINT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ctf_participation DROP poste');
        $this->addSql('ALTER TABLE ctf DROP debut_le');
        $this->addSql('DROP TABLE ctf_feedback');
        $this->addSql('DROP TABLE ctf_signalement');
        $this->addSql('DROP TABLE ctf_annonce');
    }
}
