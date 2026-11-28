<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\TableDiff;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

/** Suivi de l'envoi EmailJS des invitations d'équipe (SQLite, PostgreSQL, MySQL). */
final class Version20261127220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add EmailJS delivery tracking columns to invitation_equipe.';
    }

    public function up(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();
        $current = $this->connection->createSchemaManager()->introspectSchema();

        if (!$current->hasTable('invitation_equipe')) {
            return;
        }

        $table = $current->getTable('invitation_equipe');
        $added = [];
        $expected = [
            'statut_envoi' => new Column('statut_envoi', Type::getType(Types::STRING), [
                'length' => 30, 'notnull' => false,
            ]),
            'dernier_erreur' => new Column('dernier_erreur', Type::getType(Types::TEXT), [
                'notnull' => false,
            ]),
            'envoye_le' => new Column('envoye_le', Type::getType(Types::DATETIME_IMMUTABLE), [
                'notnull' => false,
            ]),
            'tentatives_envoi' => new Column('tentatives_envoi', Type::getType(Types::INTEGER), [
                'notnull' => true, 'default' => 0,
            ]),
        ];

        foreach ($expected as $name => $column) {
            if (!$table->hasColumn($name)) {
                $added[] = $column;
            }
        }

        if ($added === []) {
            return;
        }

        $diff = new TableDiff($table, addedColumns: $added);
        foreach ($platform->getAlterTableSQL($diff) as $sql) {
            $this->addSql($sql);
        }
    }

    public function down(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();
        $current = $this->connection->createSchemaManager()->introspectSchema();

        if (!$current->hasTable('invitation_equipe')) {
            return;
        }

        $table = $current->getTable('invitation_equipe');
        $removed = [];
        foreach (['statut_envoi', 'dernier_erreur', 'envoye_le', 'tentatives_envoi'] as $name) {
            if ($table->hasColumn($name)) {
                $removed[$name] = $table->getColumn($name);
            }
        }

        if ($removed === []) {
            return;
        }

        $diff = new TableDiff($table, droppedColumns: $removed);
        foreach ($platform->getAlterTableSQL($diff) as $sql) {
            $this->addSql($sql);
        }
    }
}
