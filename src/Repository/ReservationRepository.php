<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Member;
use App\Entity\Reservation;
use App\Entity\Work;
use App\Enum\ReservationStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\Query;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Reservation> */
final class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /** @return list<Reservation> */
    public function findForMember(Member $member): array
    {
        return $this->createQueryBuilder('reservation')
            ->addSelect('work', 'branch')
            ->join('reservation.work', 'work')
            ->join('reservation.pickupBranch', 'branch')
            ->where('reservation.member = :member')
            ->setParameter('member', $member)
            ->orderBy('reservation.requestedOn', 'DESC')
            ->addOrderBy('reservation.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Reservation> */
    public function findQueueForUpdate(Work $work): array
    {
        return $this->createQueryBuilder('reservation')
            ->where('reservation.work = :work')
            ->andWhere('reservation.status IN (:active)')
            ->setParameter('work', $work)
            ->setParameter('active', [ReservationStatus::PENDING->value, ReservationStatus::READY->value])
            ->orderBy('reservation.requestedOn', 'ASC')
            ->addOrderBy('reservation.id', 'ASC')
            ->getQuery()
            ->setHint(Query::HINT_REFRESH, true)
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getResult();
    }
}
