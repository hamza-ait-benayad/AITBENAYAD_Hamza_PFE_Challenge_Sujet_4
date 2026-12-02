<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202100000 extends AbstractMigration
{
    private const VALUES = [
        'work' => ['format', ['Livre' => 'book', 'BD' => 'comic', 'DVD' => 'dvd']],
        'copy' => ['condition_status', ['Bon' => 'good', 'Abîmé' => 'damaged', 'Perdu' => 'lost']],
        'contribution' => ['role', [
            'Auteur' => 'author', 'Traducteur' => 'translator',
            'Illustrateur' => 'illustrator', 'Réalisateur' => 'director',
        ]],
        'reservation' => ['status', [
            'En attente' => 'pending', 'À retirer' => 'ready',
            'Terminée' => 'fulfilled', 'Annulée' => 'cancelled',
        ]],
    ];

    public function getDescription(): string
    {
        return 'Convert Level 1 domain labels to PHP enum backing values';
    }

    public function up(Schema $schema): void
    {
        $this->convert();
    }

    public function down(Schema $schema): void
    {
        $this->convert(reverse: true);
    }

    private function convert(bool $reverse = false): void
    {
        foreach (self::VALUES as $table => [$column, $mapping]) {
            $updates = $reverse ? array_flip($mapping) : $mapping;
            $allowed = [...array_keys($updates), ...array_values($updates)];
            if (!$reverse && $table === 'reservation') {
                $allowed[] = 'expired';
            }

            $values = $this->connection->fetchFirstColumn(
                "SELECT DISTINCT CAST(`$column` AS BINARY) FROM `$table`",
            );
            $unknown = array_diff($values, $allowed);
            $this->abortIf(
                $unknown !== [],
                sprintf('Cannot convert %s.%s. Unmapped values: %s', $table, $column, implode(', ', $unknown)),
            );

            // Match exact spellings because MySQL collations may treat DVD and dvd as equal.
            foreach ($updates as $from => $to) {
                $this->addSql("UPDATE `$table` SET `$column` = ? WHERE CAST(`$column` AS BINARY) = ?", [$to, $from]);
            }
        }
    }
}
