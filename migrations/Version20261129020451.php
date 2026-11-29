<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261129020451 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE indice_debloque (id INT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, challenge_id INT NOT NULL, UNIQUE INDEX uniq_indice_user_challenge (user_id, challenge_id), INDEX IDX_414CD871A76ED395 (user_id), INDEX IDX_414CD87198A21AC6 (challenge_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE indice_debloque ADD CONSTRAINT FK_414CD871A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE indice_debloque ADD CONSTRAINT FK_414CD87198A21AC6 FOREIGN KEY (challenge_id) REFERENCES challenge (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE user ADD coins INT DEFAULT 500 NOT NULL, ADD owned_skins JSON NOT NULL, ADD selected_skin VARCHAR(50) DEFAULT NULL');
        $this->addSql("UPDATE `user` SET owned_skins = '[]'");
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE indice_debloque DROP FOREIGN KEY FK_414CD871A76ED395');
        $this->addSql('ALTER TABLE indice_debloque DROP FOREIGN KEY FK_414CD87198A21AC6');
        $this->addSql('DROP TABLE indice_debloque');
        $this->addSql('ALTER TABLE `user` DROP coins, DROP owned_skins, DROP selected_skin');
    }
}
