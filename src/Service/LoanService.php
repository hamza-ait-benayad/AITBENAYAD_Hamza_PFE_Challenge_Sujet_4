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
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CopyRepository $copies,
        private readonly MemberRepository $members,
        private readonly LoanRepository $loans,
    ) {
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
            $this->em->persist($loan);
            $this->em->flush();

            return $loan;
        });
    }

    /** @return bool|null True when recorded, false when already returned, null when the loan is missing. */
    public function recordReturn(int $loanId, \DateTimeImmutable $returnedOn): ?bool
    {
        return $this->em->getConnection()->transactional(function () use ($loanId, $returnedOn): ?bool {
            $loan = $this->loans->findForUpdate($loanId);
            if ($loan === null) {
                return null;
            }
            try {
                $recorded = $loan->recordReturn($returnedOn);
            } catch (\InvalidArgumentException $error) {
                throw new LoanRejected('returnedOn', $error->getMessage());
            }

            if ($recorded) {
                $this->em->flush();
            }

            return $recorded;
        });
    }
}
