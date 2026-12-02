<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enregistrer la pénalité de retard sur les prêts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE loan ADD late_penalty_cents INT UNSIGNED DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE loan DROP late_penalty_cents');
    }
}
