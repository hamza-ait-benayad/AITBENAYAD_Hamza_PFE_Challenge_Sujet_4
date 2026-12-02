<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the media library catalogue and circulation schema';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('branch');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('name', 'string', ['length' => 100]);
        $table->addColumn('address', 'string', ['length' => 200]);

        $table = $schema->createTable('work');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('title', 'string', ['length' => 200]);
        $table->addColumn('format', 'string', ['length' => 20]);
        $table->addColumn('summary', 'text', ['notnull' => false]);

        $table = $schema->createTable('contributor');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('name', 'string', ['length' => 150]);

        $table = $schema->createTable('contribution');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('work_id', 'integer');
        $table->addColumn('contributor_id', 'integer');
        $table->addColumn('role', 'string', ['length' => 30]);

        $table = $schema->createTable('edition');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('work_id', 'integer');
        $table->addColumn('publisher', 'string', ['length' => 120]);
        $table->addColumn('publication_year', 'integer');
        $table->addColumn('isbn', 'string', ['length' => 13, 'notnull' => false]);
        $table->addUniqueIndex(['isbn']);

        $table = $schema->createTable('copy');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('edition_id', 'integer');
        $table->addColumn('branch_id', 'integer');
        $table->addColumn('barcode', 'string', ['length' => 40]);
        $table->addUniqueIndex(['barcode']);
        $table->addColumn('condition_status', 'string', ['length' => 20]);

        $table = $schema->createTable('subscription_plan');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('name', 'string', ['length' => 80]);
        $table->addUniqueIndex(['name']);
        $table->addColumn('loan_limit', 'integer');
        $table->addColumn('loan_days', 'integer');

        $table = $schema->createTable('library_member');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('plan_id', 'integer');
        $table->addColumn('full_name', 'string', ['length' => 150]);
        $table->addColumn('email', 'string', ['length' => 180]);
        $table->addUniqueIndex(['email']);
        $table->addColumn('joined_on', 'date_immutable');

        $table = $schema->createTable('loan');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('copy_id', 'integer');
        $table->addColumn('member_id', 'integer');
        $table->addColumn('borrowed_on', 'date_immutable');
        $table->addColumn('due_on', 'date_immutable');
        $table->addColumn('returned_on', 'date_immutable', ['notnull' => false]);

        $table = $schema->createTable('reservation');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('work_id', 'integer');
        $table->addColumn('member_id', 'integer');
        $table->addColumn('pickup_branch_id', 'integer');
        $table->addColumn('requested_on', 'date_immutable');
        $table->addColumn('status', 'string', ['length' => 20]);

        $table = $schema->createTable('transfer');
        $table->addColumn('id', 'integer', ['autoincrement' => true]);
        $table->setPrimaryKey(['id']);
        $table->addColumn('copy_id', 'integer');
        $table->addColumn('origin_id', 'integer');
        $table->addColumn('destination_id', 'integer');
        $table->addColumn('sent_on', 'date_immutable');
        $table->addColumn('received_on', 'date_immutable', ['notnull' => false]);

        $schema->getTable('contribution')->addForeignKeyConstraint('work', ['work_id'], ['id']);
        $schema->getTable('contribution')->addForeignKeyConstraint('contributor', ['contributor_id'], ['id']);
        $schema->getTable('edition')->addForeignKeyConstraint('work', ['work_id'], ['id']);
        $schema->getTable('copy')->addForeignKeyConstraint('edition', ['edition_id'], ['id']);
        $schema->getTable('copy')->addForeignKeyConstraint('branch', ['branch_id'], ['id']);
        $schema->getTable('library_member')->addForeignKeyConstraint('subscription_plan', ['plan_id'], ['id']);
        $schema->getTable('loan')->addForeignKeyConstraint('copy', ['copy_id'], ['id']);
        $schema->getTable('loan')->addForeignKeyConstraint('library_member', ['member_id'], ['id']);
        $schema->getTable('reservation')->addForeignKeyConstraint('work', ['work_id'], ['id']);
        $schema->getTable('reservation')->addForeignKeyConstraint('library_member', ['member_id'], ['id']);
        $schema->getTable('reservation')->addForeignKeyConstraint('branch', ['pickup_branch_id'], ['id']);
        $schema->getTable('transfer')->addForeignKeyConstraint('copy', ['copy_id'], ['id']);
        $schema->getTable('transfer')->addForeignKeyConstraint('branch', ['origin_id'], ['id']);
        $schema->getTable('transfer')->addForeignKeyConstraint('branch', ['destination_id'], ['id']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('transfer');
        $schema->dropTable('reservation');
        $schema->dropTable('loan');
        $schema->dropTable('library_member');
        $schema->dropTable('subscription_plan');
        $schema->dropTable('copy');
        $schema->dropTable('edition');
        $schema->dropTable('contribution');
        $schema->dropTable('contributor');
        $schema->dropTable('work');
        $schema->dropTable('branch');
    }
}
