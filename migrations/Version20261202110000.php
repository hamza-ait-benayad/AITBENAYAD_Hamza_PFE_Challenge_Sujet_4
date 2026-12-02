<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Enregistrer la date limite de retrait des réservations';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservation ADD ready_until DATE DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE reservation DROP ready_until');
    }
}
