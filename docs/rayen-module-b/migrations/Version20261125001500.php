<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125001500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le champ solution (walkthrough admin) sur Challenge';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE challenge ADD solution LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE challenge DROP solution');
    }
}
