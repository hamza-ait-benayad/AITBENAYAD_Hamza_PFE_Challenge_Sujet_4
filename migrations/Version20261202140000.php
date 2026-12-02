<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajouter la couverture Open Library aux éditions';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition ADD cover_url VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE edition DROP cover_url');
    }
}
