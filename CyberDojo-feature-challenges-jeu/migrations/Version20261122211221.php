<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Migration initiale portable (SQLite, PostgreSQL, MySQL) du labyrinthe de challenges. */
final class Version20261122211221 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Challenge labyrinth and messenger tables.';
    }

    public function up(Schema $schema): void
    {
        $schema = new Schema();

        $challenge = $schema->createTable('challenge');
        $challenge->addColumn('id', 'integer', ['autoincrement' => true]);
        $challenge->addColumn('titre', 'string', ['length' => 150]);
        $challenge->addColumn('enonce', 'text');
        $challenge->addColumn('difficulte', 'string', ['length' => 10]);
        $challenge->addColumn('points', 'integer');
        $challenge->addColumn('flag_hash', 'string', ['length' => 255]);
        $challenge->addColumn('fichier_joint', 'string', ['length' => 255, 'notnull' => false]);
        $challenge->addColumn('actif', 'boolean');
        $challenge->addColumn('indice', 'text', ['notnull' => false]);
        $challenge->addColumn('cout_indice', 'integer');
        $challenge->addColumn('type_objet', 'string', ['length' => 20]);
        $challenge->addColumn('pos_x', 'integer', ['notnull' => false]);
        $challenge->addColumn('pos_y', 'integer', ['notnull' => false]);
        $challenge->addColumn('salle', 'string', ['length' => 50, 'notnull' => false]);
        $challenge->addColumn('prerequis_id', 'integer', ['notnull' => false]);
        $challenge->setPrimaryKey(['id']);
        $challenge->addIndex(['prerequis_id']);
        $challenge->addForeignKeyConstraint('challenge', ['prerequis_id'], ['id'], ['onDelete' => 'SET NULL']);

        $messenger = $schema->createTable('messenger_messages');
        $messenger->addColumn('id', 'bigint', ['autoincrement' => true]);
        $messenger->addColumn('body', 'text');
        $messenger->addColumn('headers', 'text');
        $messenger->addColumn('queue_name', 'string', ['length' => 190]);
        $messenger->addColumn('created_at', 'datetime');
        $messenger->addColumn('available_at', 'datetime');
        $messenger->addColumn('delivered_at', 'datetime', ['notnull' => false]);
        $messenger->setPrimaryKey(['id']);
        $messenger->addIndex(['queue_name', 'available_at', 'delivered_at', 'id']);

        foreach ($schema->toSql($this->connection->getDatabasePlatform()) as $sql) {
            $this->addSql($sql);
        }
    }

    public function down(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();
        $this->addSql($platform->getDropTableSQL('challenge'));
        $this->addSql($platform->getDropTableSQL('messenger_messages'));
    }
}
