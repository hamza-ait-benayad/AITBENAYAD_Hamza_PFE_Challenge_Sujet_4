<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Copy;
use App\Entity\Transfer;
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

    public function hasOpenTransfer(int $copyId): bool
    {
        return $this->getEntityManager()->getRepository(Transfer::class)->count([
            'copy' => $copyId,
            'receivedOn' => null,
        ]) > 0;
    }
}
