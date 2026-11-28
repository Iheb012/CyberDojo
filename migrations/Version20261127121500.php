<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\Index;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Schema\TableDiff;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

/** Module CTF : cours, certificats, équipes, invitations, participations et CTF. */
final class Version20261127121500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'CyberDojo CTF feature: users, courses, certificates, teams, invitations, CTFs and participation.';
    }

    public function up(Schema $schema): void
    {
        // Le schéma fourni par Doctrine Migrations est vide : on construit un
        // schéma cible autonome, puis on génère le SQL adapté à la plateforme.
        $schema = new Schema();
        $platform = $this->connection->getDatabasePlatform();

        // ---Identité et contenu pédagogique---
        $user = $schema->createTable('app_user');
        $user->addColumn('id', 'integer', ['autoincrement' => true]);
        $user->addColumn('email', 'string', ['length' => 180]);
        $user->addColumn('pseudo', 'string', ['length' => 80]);
        $user->addColumn('badge', 'string', ['length' => 80, 'notnull' => false]);
        $user->addColumn('password', 'string', ['length' => 255]);
        $user->addColumn('roles', 'json');
        $user->addColumn('points', 'integer');
        $user->addColumn('is_verified', 'boolean');
        $user->addColumn('is_blocked', 'boolean');
        $user->addColumn('created_at', 'datetime_immutable');
        $user->setPrimaryKey(['id']);
        $user->addUniqueIndex(['email'], 'UNIQ_USER_EMAIL');
        $user->addUniqueIndex(['badge'], 'UNIQ_USER_BADGE');

        $categorie = $schema->createTable('categorie');
        $categorie->addColumn('id', 'integer', ['autoincrement' => true]);
        $categorie->addColumn('nom', 'string', ['length' => 120]);
        $categorie->addColumn('description', 'text', ['notnull' => false]);
        $categorie->setPrimaryKey(['id']);

        $cours = $schema->createTable('cours');
        $cours->addColumn('id', 'integer', ['autoincrement' => true]);
        $cours->addColumn('titre', 'string', ['length' => 150]);
        $cours->addColumn('slug', 'string', ['length' => 160]);
        $cours->addColumn('description', 'text');
        $cours->addColumn('niveau', 'string', ['length' => 40]);
        $cours->addColumn('image', 'string', ['length' => 255, 'notnull' => false]);
        $cours->addColumn('publie', 'boolean');
        $cours->addColumn('ordre', 'integer');
        $cours->addColumn('created_at', 'datetime_immutable');
        $cours->addColumn('categorie_id', 'integer', ['notnull' => false]);
        $cours->setPrimaryKey(['id']);
        $cours->addUniqueIndex(['slug']);
        $cours->addForeignKeyConstraint('categorie', ['categorie_id'], ['id'], ['onDelete' => 'SET NULL']);

        $module = $schema->createTable('module');
        $module->addColumn('id', 'integer', ['autoincrement' => true]);
        $module->addColumn('titre', 'string', ['length' => 150]);
        $module->addColumn('description', 'text');
        $module->addColumn('contenu', 'text');
        $module->addColumn('ordre', 'integer');
        $module->addColumn('fichier_pdf', 'string', ['length' => 255, 'notnull' => false]);
        $module->addColumn('cours_id', 'integer');
        $module->setPrimaryKey(['id']);
        $module->addForeignKeyConstraint('cours', ['cours_id'], ['id'], ['onDelete' => 'CASCADE']);

        // ---CTF et épreuves---
        $ctf = $schema->createTable('ctf');
        $ctf->addColumn('id', 'integer', ['autoincrement' => true]);
        $ctf->addColumn('titre', 'string', ['length' => 150]);
        $ctf->addColumn('slug', 'string', ['length' => 160]);
        $ctf->addColumn('description', 'text');
        $ctf->addColumn('icone', 'string', ['length' => 10]);
        $ctf->addColumn('difficulte', 'string', ['length' => 20]);
        $ctf->addColumn('mode', 'string', ['length' => 10]);
        $ctf->addColumn('points_requis', 'integer');
        $ctf->addColumn('actif', 'boolean');
        $ctf->addColumn('date_debut', 'datetime_immutable', ['notnull' => false]);
        $ctf->addColumn('date_fin', 'datetime_immutable', ['notnull' => false]);
        $ctf->addColumn('created_at', 'datetime_immutable');
        $ctf->addColumn('created_by_id', 'integer', ['notnull' => false]);
        $ctf->setPrimaryKey(['id']);
        $ctf->addUniqueIndex(['slug']);
        $ctf->addForeignKeyConstraint('app_user', ['created_by_id'], ['id'], ['onDelete' => 'SET NULL']);

        // ---Soumissions : points une seule fois par (User, Challenge)---
        $soumission = $schema->createTable('soumission');
        $soumission->addColumn('id', 'integer', ['autoincrement' => true]);
        $soumission->addColumn('user_id', 'integer');
        $soumission->addColumn('challenge_id', 'integer');
        $soumission->addColumn('flag_soumis', 'string', ['length' => 255]);
        $soumission->addColumn('correct', 'boolean');
        $soumission->addColumn('created_at', 'datetime_immutable');
        $soumission->setPrimaryKey(['id']);
        $soumission->addUniqueIndex(['user_id', 'challenge_id'], 'UNIQ_SOUMISSION_USER_CHALLENGE');
        $soumission->addForeignKeyConstraint('app_user', ['user_id'], ['id'], ['onDelete' => 'CASCADE']);
        $soumission->addForeignKeyConstraint('challenge', ['challenge_id'], ['id'], ['onDelete' => 'CASCADE']);

        // ---Équipes et invitations---
        $equipe = $schema->createTable('equipe');
        $equipe->addColumn('id', 'integer', ['autoincrement' => true]);
        $equipe->addColumn('nom', 'string', ['length' => 120]);
        $equipe->addColumn('description', 'text', ['notnull' => false]);
        $equipe->addColumn('capacite', 'integer');
        $equipe->addColumn('created_at', 'datetime_immutable');
        $equipe->addColumn('createur_id', 'integer');
        $equipe->addColumn('ctf_id', 'integer');
        $equipe->setPrimaryKey(['id']);
        $equipe->addForeignKeyConstraint('app_user', ['createur_id'], ['id'], ['onDelete' => 'CASCADE']);
        $equipe->addForeignKeyConstraint('ctf', ['ctf_id'], ['id'], ['onDelete' => 'CASCADE']);

        $equipeMembre = $schema->createTable('equipe_membre');
        $equipeMembre->addColumn('equipe_id', 'integer');
        $equipeMembre->addColumn('user_id', 'integer');
        $equipeMembre->setPrimaryKey(['equipe_id', 'user_id']);
        $equipeMembre->addForeignKeyConstraint('equipe', ['equipe_id'], ['id'], ['onDelete' => 'CASCADE']);
        $equipeMembre->addForeignKeyConstraint('app_user', ['user_id'], ['id'], ['onDelete' => 'CASCADE']);

        $invitation = $schema->createTable('invitation_equipe');
        $invitation->addColumn('id', 'integer', ['autoincrement' => true]);
        $invitation->addColumn('email', 'string', ['length' => 180]);
        $invitation->addColumn('token', 'string', ['length' => 64]);
        $invitation->addColumn('statut', 'string', ['length' => 255]);
        $invitation->addColumn('created_at', 'datetime_immutable');
        $invitation->addColumn('expire_le', 'datetime_immutable');
        $invitation->addColumn('accepte_le', 'datetime_immutable', ['notnull' => false]);
        $invitation->addColumn('email_accepte', 'string', ['length' => 180, 'notnull' => false]);
        $invitation->addColumn('equipe_id', 'integer');
        $invitation->addColumn('ctf_id', 'integer');
        $invitation->addColumn('invited_by_id', 'integer');
        $invitation->setPrimaryKey(['id']);
        $invitation->addUniqueIndex(['token']);
        $invitation->addForeignKeyConstraint('equipe', ['equipe_id'], ['id'], ['onDelete' => 'CASCADE']);
        $invitation->addForeignKeyConstraint('ctf', ['ctf_id'], ['id'], ['onDelete' => 'CASCADE']);
        $invitation->addForeignKeyConstraint('app_user', ['invited_by_id'], ['id'], ['onDelete' => 'CASCADE']);

        // ---Participations (y compris invités externes, token limité à une CTF)---
        $participation = $schema->createTable('participation_ctf');
        $participation->addColumn('id', 'integer', ['autoincrement' => true]);
        $participation->addColumn('statut', 'string', ['length' => 255]);
        $participation->addColumn('score', 'integer');
        $participation->addColumn('commence_le', 'datetime_immutable');
        $participation->addColumn('termine_le', 'datetime_immutable', ['notnull' => false]);
        $participation->addColumn('email_invite', 'string', ['length' => 180, 'notnull' => false]);
        $participation->addColumn('guest_token', 'string', ['length' => 64, 'notnull' => false]);
        $participation->addColumn('challenges_resolues', 'json');
        $participation->addColumn('ctf_id', 'integer');
        $participation->addColumn('user_id', 'integer', ['notnull' => false]);
        $participation->addColumn('equipe_id', 'integer', ['notnull' => false]);
        $participation->setPrimaryKey(['id']);
        $participation->addUniqueIndex(['guest_token']);
        $participation->addForeignKeyConstraint('ctf', ['ctf_id'], ['id'], ['onDelete' => 'CASCADE']);
        $participation->addForeignKeyConstraint('app_user', ['user_id'], ['id'], ['onDelete' => 'CASCADE']);
        $participation->addForeignKeyConstraint('equipe', ['equipe_id'], ['id'], ['onDelete' => 'CASCADE']);

        // ---Laboratoires et sessions (capacité = sessions confirmées simultanées)---
        $lab = $schema->createTable('lab');
        $lab->addColumn('id', 'integer', ['autoincrement' => true]);
        $lab->addColumn('nom', 'string', ['length' => 120]);
        $lab->addColumn('description', 'text', ['notnull' => false]);
        $lab->addColumn('capacite', 'integer');
        $lab->addColumn('actif', 'boolean');
        $lab->addColumn('created_at', 'datetime_immutable');
        $lab->setPrimaryKey(['id']);

        $labSession = $schema->createTable('lab_session');
        $labSession->addColumn('id', 'integer', ['autoincrement' => true]);
        $labSession->addColumn('statut', 'string', ['length' => 255]);
        $labSession->addColumn('debut', 'datetime_immutable', ['notnull' => false]);
        $labSession->addColumn('fin', 'datetime_immutable', ['notnull' => false]);
        $labSession->addColumn('note', 'float', ['notnull' => false]);
        $labSession->addColumn('created_at', 'datetime_immutable');
        $labSession->addColumn('lab_id', 'integer');
        $labSession->addColumn('user_id', 'integer');
        $labSession->addColumn('ctf_id', 'integer', ['notnull' => false]);
        $labSession->setPrimaryKey(['id']);
        $labSession->addForeignKeyConstraint('lab', ['lab_id'], ['id'], ['onDelete' => 'CASCADE']);
        $labSession->addForeignKeyConstraint('app_user', ['user_id'], ['id'], ['onDelete' => 'CASCADE']);
        $labSession->addForeignKeyConstraint('ctf', ['ctf_id'], ['id'], ['onDelete' => 'SET NULL']);

        // ---Certificats---
        $certificat = $schema->createTable('certificat');
        $certificat->addColumn('id', 'integer', ['autoincrement' => true]);
        $certificat->addColumn('code', 'string', ['length' => 80]);
        $certificat->addColumn('type', 'string', ['length' => 255]);
        $certificat->addColumn('nom_affiche', 'string', ['length' => 255]);
        $certificat->addColumn('delivre_le', 'datetime_immutable');
        $certificat->addColumn('fichier_pdf', 'string', ['length' => 255, 'notnull' => false]);
        $certificat->addColumn('destinataire_id', 'integer', ['notnull' => false]);
        $certificat->addColumn('cours_id', 'integer', ['notnull' => false]);
        $certificat->addColumn('ctf_id', 'integer', ['notnull' => false]);
        $certificat->addColumn('equipe_id', 'integer', ['notnull' => false]);
        $certificat->setPrimaryKey(['id']);
        $certificat->addUniqueIndex(['code']);
        $certificat->addForeignKeyConstraint('app_user', ['destinataire_id'], ['id'], ['onDelete' => 'SET NULL']);
        $certificat->addForeignKeyConstraint('cours', ['cours_id'], ['id'], ['onDelete' => 'SET NULL']);
        $certificat->addForeignKeyConstraint('ctf', ['ctf_id'], ['id'], ['onDelete' => 'SET NULL']);
        $certificat->addForeignKeyConstraint('equipe', ['equipe_id'], ['id'], ['onDelete' => 'SET NULL']);

        foreach ($schema->toSql($platform) as $sql) {
            $this->addSql($sql);
        }

        // Rattachement des challenges existants aux CTF. On laisse DBAL générer le SQL
        // d'ALTER (reconstruction de table sous SQLite, ALTER natif ailleurs) afin que
        // la contrainte et l'index portent exactement les noms attendus par le mapping.
        $current = $this->connection->createSchemaManager()->introspectSchema();
        if ($current->hasTable('challenge') && !$current->getTable('challenge')->hasColumn('ctf_id')) {
            $diff = new TableDiff(
                $current->getTable('challenge'),
                addedColumns: [new Column('ctf_id', Type::getType(Types::INTEGER), ['notnull' => false])],
                addedIndexes: [new Index('IDX_D7098951B4BD2EA5', ['ctf_id'])],
                addedForeignKeys: [new ForeignKeyConstraint(
                    ['ctf_id'], 'ctf', ['id'], 'FK_D7098951B4BD2EA5', [
                        'onUpdate' => 'NO ACTION',
                        'onDelete' => 'SET NULL',
                    ],
                )],
            );

            foreach ($platform->getAlterTableSQL($diff) as $sql) {
                $this->addSql($sql);
            }
        }
    }

    public function down(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();
        $current = $this->connection->createSchemaManager()->introspectSchema();

        foreach ([
            'certificat', 'lab_session', 'lab', 'participation_ctf', 'invitation_equipe',
            'equipe_membre', 'equipe', 'soumission', 'module', 'cours', 'categorie', 'ctf', 'app_user',
        ] as $table) {
            if ($current->hasTable($table)) {
                $this->addSql($platform->getDropTableSQL($table));
            }
        }

        if ($current->hasTable('challenge') && $current->getTable('challenge')->hasColumn('ctf_id')) {
            if ($platform instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform) {
                $this->addSql('ALTER TABLE challenge DROP CONSTRAINT IF EXISTS FK_D7098951B4BD2EA5');
                $this->addSql('DROP INDEX IF EXISTS IDX_D7098951B4BD2EA5');
            } elseif (!$platform instanceof \Doctrine\DBAL\Platforms\SQLitePlatform) {
                $this->addSql('ALTER TABLE challenge DROP FOREIGN KEY FK_D7098951B4BD2EA5');
                $this->addSql('DROP INDEX IDX_D7098951B4BD2EA5');
            }
            if (!$platform instanceof \Doctrine\DBAL\Platforms\PostgreSQLPlatform) {
                $this->addSql('ALTER TABLE challenge DROP COLUMN ctf_id');
            } else {
                $this->addSql('ALTER TABLE challenge DROP COLUMN ctf_id');
            }
        }
    }
}
