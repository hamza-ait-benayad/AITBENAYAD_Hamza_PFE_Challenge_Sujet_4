<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Transfer;
use App\Entity\Work;
use App\Enum\CopyCondition;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Copy> */
final class CopyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Copy::class);
    }

    public function findForUpdate(int $copyId): ?Copy
    {
        return $this->find($copyId, LockMode::PESSIMISTIC_WRITE);
    }

    /** @return list<int> */
    public function findBorrowableIdsForWork(Work $work): array
    {
        return $this->createQueryBuilder('copy')
            ->select('copy.id')
            ->join('copy.edition', 'edition')
            ->leftJoin(Loan::class, 'activeLoan', 'ON', 'IDENTITY(activeLoan.copy) = copy.id AND activeLoan.returnedOn IS NULL')
            ->leftJoin(Transfer::class, 'openTransfer', 'ON', 'IDENTITY(openTransfer.copy) = copy.id AND openTransfer.receivedOn IS NULL')
            ->where('edition.work = :work')
            ->andWhere('copy.conditionStatus = :condition')
            ->andWhere('activeLoan.id IS NULL')
            ->andWhere('openTransfer.id IS NULL')
            ->setParameter('work', $work)
            ->setParameter('condition', CopyCondition::GOOD)
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function hasOpenTransfer(int $copyId): bool
    {
        return $this->getEntityManager()->getRepository(Transfer::class)->count([
            'copy' => $copyId,
            'receivedOn' => null,
        ]) > 0;
    }
}
