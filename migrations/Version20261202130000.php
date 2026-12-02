<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Créer les comptes utilisateurs et les relier aux adhérents';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE user_account (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL, member_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_253B48AEE7927C74 (email), UNIQUE INDEX UNIQ_253B48AE7597D3FE (member_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE user_account ADD CONSTRAINT FK_ACCOUNT_MEMBER FOREIGN KEY (member_id) REFERENCES library_member (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE user_account');
    }
}
