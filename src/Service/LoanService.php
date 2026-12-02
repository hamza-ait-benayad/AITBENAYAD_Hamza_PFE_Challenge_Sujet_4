<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Loan;
use App\Enum\CopyCondition;
use App\Exception\LoanRejected;
use App\Repository\CopyRepository;
use App\Repository\LoanRepository;
use App\Repository\MemberRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class LoanService
{
    private const DAILY_LATE_PENALTY_CENTS = 100;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CopyRepository $copies,
        private readonly MemberRepository $members,
        private readonly LoanRepository $loans,
        private readonly ReservationService $reservations,
    ) {
    }

    public function extend(int $loanId, string $expectedDueOn): ?\DateTimeImmutable
    {
        return $this->em->getConnection()->transactional(function () use ($loanId, $expectedDueOn): ?\DateTimeImmutable {
            $loan = $this->loans->findForUpdate($loanId);
            if ($loan === null) {
                return null;
            }
            if ($loan->getReturnedOn() !== null) {
                throw new LoanRejected('dueOn', 'Un prêt clôturé ne peut pas être prolongé.');
            }
            if ($loan->getDueOn()->format('Y-m-d') !== $expectedDueOn) {
                throw new LoanRejected('dueOn', 'L’échéance a changé. Vérifiez la nouvelle date avant de prolonger le prêt.');
            }
            if ($this->reservations->hasWaitingReservation($loan->getCopy()->getEdition()->getWork(), new \DateTimeImmutable('today'))) {
                throw new LoanRejected('dueOn', 'Cette œuvre est réservée. Le prêt ne peut pas être prolongé.');
            }

            $plan = $loan->getMember()->getPlan();
            $this->em->refresh($plan, LockMode::PESSIMISTIC_READ);
            $interval = new \DateInterval('P'.$plan->getLoanDays().'D');
            $dueOn = $loan->getDueOn()->add($interval);
            if ($dueOn <= $loan->getDueOn() || (int) $dueOn->format('Y') > 9999) {
                throw new LoanRejected('dueOn', 'La formule ne permet pas de calculer une nouvelle échéance valide.');
            }

            $loan->extendUntil($dueOn);
            $this->em->flush();

            return $dueOn;
        });
    }

    public function create(int $copyId, int $memberId, \DateTimeImmutable $borrowedOn): Loan
    {
        return $this->em->getConnection()->transactional(function () use ($copyId, $memberId, $borrowedOn): Loan {
            // All loan creations lock the copy first, then the member, before reading the active loans.
            $copy = $this->copies->findForUpdate($copyId);
            if ($copy?->getConditionStatus() !== CopyCondition::GOOD) {
                throw new LoanRejected('copy', 'Choisissez un exemplaire en bon état.');
            }

            $member = $this->members->findForUpdate($memberId);
            if ($member === null) {
                throw new LoanRejected('member', 'Cet adhérent est introuvable.');
            }
            $plan = $member->getPlan();
            $this->em->refresh($plan, LockMode::PESSIMISTIC_READ);

            if ($this->loans->hasActiveLoanForCopy($copyId)) {
                throw new LoanRejected('copy', 'Cet exemplaire fait déjà l’objet d’un prêt en cours.');
            }
            if ($this->copies->hasOpenTransfer($copyId)) {
                throw new LoanRejected('copy', 'Cet exemplaire est en cours de transfert.');
            }
            if ($this->loans->countActiveLoansForMember($memberId) >= $plan->getLoanLimit()) {
                throw new LoanRejected('member', 'Cet adhérent a atteint la limite de prêts de sa formule.');
            }

            $dueOn = $borrowedOn->add(new \DateInterval('P'.$plan->getLoanDays().'D'));
            if ((int) $dueOn->format('Y') > 9999) {
                throw new LoanRejected('borrowedOn', 'La date d’emprunt donne une échéance hors calendrier.');
            }

            $loan = new Loan($copy, $member, $borrowedOn, $dueOn, null);
            if (!$this->reservations->claimForLoan($copy, $memberId, $borrowedOn)) {
                throw new LoanRejected('copy', 'Cet exemplaire est réservé en priorité au premier adhérent de la file, sur son site de retrait.');
            }

            $this->em->persist($loan);
            $this->em->flush();

            return $loan;
        });
    }

    /** @return bool|null True when recorded, false when already returned, null when the loan is missing. */
    public function recordReturn(int $loanId, \DateTimeImmutable $returnedOn, ?CopyCondition $condition = null): ?bool
    {
        return $this->em->getConnection()->transactional(function () use ($loanId, $returnedOn, $condition): ?bool {
            $loan = $this->loans->findForUpdate($loanId);
            if ($loan === null) {
                return null;
            }
            try {
                $recorded = $loan->recordReturn($returnedOn, self::DAILY_LATE_PENALTY_CENTS);
            } catch (\InvalidArgumentException $error) {
                throw new LoanRejected('returnedOn', $error->getMessage());
            }

            if ($recorded) {
                $copy = $loan->getCopy();
                $this->em->refresh($copy, LockMode::PESSIMISTIC_WRITE);
                if ($condition !== null) {
                    $copy->setConditionStatus($condition);
                }
                $this->reservations->offerReturnedCopy($copy, $returnedOn);
                $this->em->flush();
            }

            return $recorded;
        });
    }
}
