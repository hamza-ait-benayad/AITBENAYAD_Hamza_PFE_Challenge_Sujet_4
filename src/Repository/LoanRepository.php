<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Loan;
use App\Entity\Member;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Loan> */
final class LoanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Loan::class);
    }

    public function hasActiveLoanForCopy(int $copyId): bool
    {
        return $this->count(['copy' => $copyId, 'returnedOn' => null]) > 0;
    }

    public function findForUpdate(int $loanId): ?Loan
    {
        return $this->find($loanId, LockMode::PESSIMISTIC_WRITE);
    }

    public function countActiveLoansForMember(int $memberId): int
    {
        return $this->count(['member' => $memberId, 'returnedOn' => null]);
    }

    /** @return array{total: int, topWorks: list<array{id: int, title: string, loans: string|int}>} */
    public function catalogueStatistics(int $year): array
    {
        $loans = $this->createQueryBuilder('loan')
            ->where('loan.borrowedOn >= :start AND loan.borrowedOn < :end')
            ->setParameter('start', new \DateTimeImmutable(sprintf('%04d-01-01', $year)))
            ->setParameter('end', new \DateTimeImmutable(sprintf('%04d-01-01', $year + 1)));

        return [
            'total' => (int) (clone $loans)->select('COUNT(loan.id)')->getQuery()->getSingleScalarResult(),
            'topWorks' => $loans->select('work.id AS id', 'work.title AS title', 'COUNT(loan.id) AS loans')
                ->join('loan.copy', 'copy')
                ->join('copy.edition', 'edition')
                ->join('edition.work', 'work')
                ->groupBy('work.id', 'work.title')
                ->orderBy('loans', 'DESC')
                ->addOrderBy('work.title', 'ASC')
                ->addOrderBy('work.id', 'ASC')
                ->setMaxResults(10)
                ->getQuery()
                ->getArrayResult(),
        ];
    }

    /** @return list<Loan> */
    public function findForMember(Member $member): array
    {
        return $this->createQueryBuilder('loan')
            ->addSelect('copy', 'edition', 'work')
            ->join('loan.copy', 'copy')
            ->join('copy.edition', 'edition')
            ->join('edition.work', 'work')
            ->where('loan.member = :member')
            ->setParameter('member', $member)
            ->orderBy('loan.borrowedOn', 'DESC')
            ->addOrderBy('loan.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
