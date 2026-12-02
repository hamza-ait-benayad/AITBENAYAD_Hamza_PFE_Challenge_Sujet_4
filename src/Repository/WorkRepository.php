<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Work;
use App\Enum\DocumentFormat;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Work> */
final class WorkRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Work::class);
    }

    /** @return array{works: list<Work>, page: int, lastPage: int, total: int} */
    public function searchCatalogue(string $search, ?DocumentFormat $format, int $page): array
    {
        $works = $this->createQueryBuilder('work');
        if ($format !== null) {
            $works->andWhere('work.format = :format')->setParameter('format', $format->value);
        }

        if ($search !== '') {
            $contributors = $this->getEntityManager()->createQueryBuilder()
                ->select('1')
                ->from(Contribution::class, 'contribution')
                ->join('contribution.contributor', 'contributor')
                ->where('contribution.work = work')
                ->andWhere("contributor.name LIKE :search ESCAPE '!'");

            $matches = $works->expr()->orX(
                "work.title LIKE :search ESCAPE '!'",
                $works->expr()->exists($contributors->getDQL()),
            );
            $isbn = strtoupper(str_replace([' ', '-'], '', $search));
            if (preg_match('/^(?:[0-9]{9}[0-9X]|[0-9]{13})$/D', $isbn) === 1) {
                $editions = $this->getEntityManager()->createQueryBuilder()
                    ->select('1')
                    ->from(Edition::class, 'edition')
                    ->where('edition.work = work')
                    ->andWhere('edition.isbn = :isbn');
                $matches->add($works->expr()->exists($editions->getDQL()));
                $works->setParameter('isbn', $isbn);
            }

            $literal = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $works->andWhere($matches)->setParameter('search', '%'.$literal.'%');
        }

        return $this->paginate($works, $page);
    }

    /** @return array{works: list<Work>, page: int, lastPage: int, total: int} */
    public function findNeverBorrowed(int $page): array
    {
        $borrowed = $this->getEntityManager()->createQueryBuilder()
            ->select('1')
            ->from(Loan::class, 'loan')
            ->join('loan.copy', 'copy')
            ->join('copy.edition', 'edition')
            ->where('edition.work = work');
        $works = $this->createQueryBuilder('work')
            ->where('NOT EXISTS ('.$borrowed->getDQL().')');

        return $this->paginate($works, $page);
    }

    /** @return array{works: list<Work>, page: int, lastPage: int, total: int} */
    private function paginate(QueryBuilder $works, int $page): array
    {
        $pageSize = 25;
        $total = (int) (clone $works)->select('COUNT(work.id)')->getQuery()->getSingleScalarResult();
        $lastPage = max(1, (int) ceil($total / $pageSize));
        $page = min(max(1, $page), $lastPage);

        return [
            'works' => $works->orderBy('work.title', 'ASC')
                ->addOrderBy('work.id', 'ASC')
                ->setFirstResult(($page - 1) * $pageSize)
                ->setMaxResults($pageSize)
                ->getQuery()
                ->getResult(),
            'page' => $page,
            'lastPage' => $lastPage,
            'total' => $total,
        ];
    }
}
