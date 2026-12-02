<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Contribution;
use App\Entity\Contributor;
use App\Entity\Edition;
use App\Entity\Work;
use App\Enum\ContributionRole;
use App\Enum\DocumentFormat;
use Doctrine\ORM\EntityManagerInterface;

final class CatalogueImportService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** @return array<string, Edition> */
    public function existingEditions(array $isbns): array
    {
        $existing = [];
        foreach ($this->em->getRepository(Edition::class)->findBy(['isbn' => $isbns]) as $edition) {
            $existing[$edition->getIsbn()] = $edition;
        }

        return $existing;
    }

    /** @return array{created: int, skipped: int} */
    public function import(array $rows): array
    {
        $existing = $this->existingEditions(array_keys($rows));
        $books = [];
        foreach (array_diff_key($rows, $existing) as $isbn => $row) {
            $year = filter_var($row['year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => (int) date('Y') + 1]]);
            $work = null;
            if ($row['workId'] !== '') {
                $workId = filter_var($row['workId'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $work = $workId === false ? null : $this->em->find(Work::class, $workId);
                if ($work === null || $work->getFormat() === DocumentFormat::DVD) {
                    throw new \InvalidArgumentException("ISBN $isbn — indiquez l’identifiant d’une œuvre imprimée existante.");
                }
            }
            if (($work === null && ($row['title'] === '' || mb_strlen($row['title']) > 200))
                || $row['publisher'] === '' || mb_strlen($row['publisher']) > 120 || $year === false
            ) {
                throw new \InvalidArgumentException("ISBN $isbn — vérifiez le titre, l’éditeur et l’année.");
            }
            $authors = $work === null
                ? array_unique(array_filter(array_map('trim', preg_split('/\R/u', $row['authors']) ?: []), 'strlen'))
                : [];
            foreach ($authors as $author) {
                if (mb_strlen($author) > 150) {
                    throw new \InvalidArgumentException("ISBN $isbn — un nom d’auteur dépasse 150 caractères.");
                }
            }

            $books[$isbn] = [$row, $year, $work, $authors];
        }

        foreach ($books as $isbn => [$row, $year, $work, $authors]) {
            if ($work === null) {
                $work = new Work($row['title'], $row['format'], null);
                $this->em->persist($work);
            }
            foreach ($authors as $author) {
                $contributor = new Contributor($author);
                $this->em->persist($contributor);
                $this->em->persist(new Contribution($work, $contributor, ContributionRole::AUTHOR));
            }
            $this->em->persist(new Edition($work, $row['publisher'], $year, (string) $isbn, $row['cover']));
        }
        $this->em->flush();

        return ['created' => count($books), 'skipped' => count($existing)];
    }
}
