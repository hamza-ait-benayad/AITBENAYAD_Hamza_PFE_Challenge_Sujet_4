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
