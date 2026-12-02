<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Copy;
use App\Entity\Reservation;
use App\Entity\Work;
use App\Enum\CopyCondition;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** The caller owns the transaction and flushes the reservation changes. */
final class ReservationService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReservationRepository $reservations,
    ) {
    }

    public function claimForLoan(Copy $copy, int $memberId, \DateTimeImmutable $borrowedOn): bool
    {
        $queue = $this->lockReservationQueue($copy->getEdition()->getWork());
        $first = $this->firstEligibleReservation($queue, $borrowedOn);
        if ($first !== null
            && ($first->getMember()->getId() !== $memberId
                || $first->getPickupBranch()->getId() !== $copy->getBranch()->getId())
        ) {
            return false;
        }

        $this->expireReservations($queue, $borrowedOn);
        $first?->setStatus(ReservationStatus::FULFILLED);

        return true;
    }

    public function offerReturnedCopy(Copy $copy, \DateTimeImmutable $returnedOn): void
    {
        $queue = $this->lockReservationQueue($copy->getEdition()->getWork());
        $first = $this->firstEligibleReservation($queue, $returnedOn);
        $this->expireReservations($queue, $returnedOn);
        if ($first?->getStatus() === ReservationStatus::PENDING
            && $copy->getConditionStatus() === CopyCondition::GOOD
            && $first->getPickupBranch()->getId() === $copy->getBranch()->getId()
        ) {
            $first->markReady($returnedOn);
        }
    }

    public function hasWaitingReservation(Work $work, \DateTimeImmutable $date): bool
    {
        return $this->firstEligibleReservation($this->lockReservationQueue($work), $date) !== null;
    }

    /** @return list<Reservation> */
    private function lockReservationQueue(Work $work): array
    {
        $this->em->refresh($work, LockMode::PESSIMISTIC_WRITE);

        return $this->reservations->findQueueForUpdate($work);
    }

    /** @param list<Reservation> $queue */
    private function firstEligibleReservation(array $queue, \DateTimeImmutable $date): ?Reservation
    {
        foreach ($queue as $reservation) {
            if (!$reservation->isPastPickupDeadline($date)) {
                return $reservation;
            }
        }

        return null;
    }

    /** @param list<Reservation> $queue */
    private function expireReservations(array $queue, \DateTimeImmutable $date): void
    {
        foreach ($queue as $reservation) {
            if ($reservation->isPastPickupDeadline($date)) {
                $reservation->setStatus(ReservationStatus::EXPIRED);
            }
        }
    }
}
