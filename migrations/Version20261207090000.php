<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Course rooms: Category::$salle, timed labs (lab, lab_session) and module progress.
 */
final class Version20261207090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Course rooms: category.salle, lab, lab_session, module_progress';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE category ADD salle VARCHAR(50) DEFAULT NULL');

        $this->addSql('CREATE TABLE lab (id INT AUTO_INCREMENT NOT NULL, titre VARCHAR(160) NOT NULL, description LONGTEXT NOT NULL, type VARCHAR(20) NOT NULL, duree_secondes INT DEFAULT 900 NOT NULL, points INT DEFAULT 30 NOT NULL, flag_hash VARCHAR(255) DEFAULT NULL, scenario LONGTEXT DEFAULT NULL, fichier_compose VARCHAR(255) DEFAULT NULL, ordre INT DEFAULT 0 NOT NULL, actif TINYINT(1) DEFAULT 1 NOT NULL, module_id INT NOT NULL, INDEX IDX_61D6B1C4AFC2B591 (module_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE lab_session (id INT AUTO_INCREMENT NOT NULL, started_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, finished_at DATETIME DEFAULT NULL, status VARCHAR(12) NOT NULL, user_id INT NOT NULL, lab_id INT NOT NULL, INDEX IDX_BCD798BF628913D5 (lab_id), INDEX idx_lab_session_user_lab (user_id, lab_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE module_progress (id INT AUTO_INCREMENT NOT NULL, completed_at DATETIME NOT NULL, user_id INT NOT NULL, module_id INT NOT NULL, INDEX IDX_46C121B8AFC2B591 (module_id), UNIQUE INDEX uniq_module_progress_user_module (user_id, module_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');

        $this->addSql('ALTER TABLE lab ADD CONSTRAINT FK_61D6B1C4AFC2B591 FOREIGN KEY (module_id) REFERENCES module (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lab_session ADD CONSTRAINT FK_BCD798BFA76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE lab_session ADD CONSTRAINT FK_BCD798BF628913D5 FOREIGN KEY (lab_id) REFERENCES lab (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE module_progress ADD CONSTRAINT FK_46C121B8A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE module_progress ADD CONSTRAINT FK_46C121B8AFC2B591 FOREIGN KEY (module_id) REFERENCES module (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE module_progress DROP FOREIGN KEY FK_46C121B8A76ED395');
        $this->addSql('ALTER TABLE module_progress DROP FOREIGN KEY FK_46C121B8AFC2B591');
        $this->addSql('ALTER TABLE lab_session DROP FOREIGN KEY FK_BCD798BFA76ED395');
        $this->addSql('ALTER TABLE lab_session DROP FOREIGN KEY FK_BCD798BF628913D5');
        $this->addSql('ALTER TABLE lab DROP FOREIGN KEY FK_61D6B1C4AFC2B591');
        $this->addSql('DROP TABLE module_progress');
        $this->addSql('DROP TABLE lab_session');
        $this->addSql('DROP TABLE lab');
        $this->addSql('ALTER TABLE category DROP salle');
    }
}
