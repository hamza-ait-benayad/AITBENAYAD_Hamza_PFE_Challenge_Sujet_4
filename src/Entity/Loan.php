<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LoanRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LoanRepository::class)]
#[ORM\Table(name: 'loan')]
class Loan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'copy_id', nullable: false)]
    private Copy $copy;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'member_id', nullable: false)]
    private Member $member;

    #[ORM\Column(name: 'borrowed_on', type: 'date_immutable')]
    private \DateTimeImmutable $borrowedOn;

    #[ORM\Column(name: 'due_on', type: 'date_immutable')]
    private \DateTimeImmutable $dueOn;

    #[ORM\Column(name: 'returned_on', type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $returnedOn;

    #[ORM\Column(name: 'late_penalty_cents', options: ['default' => 0, 'unsigned' => true])]
    private int $latePenaltyCents = 0;

    public function __construct(
        Copy $copy,
        Member $member,
        \DateTimeImmutable $borrowedOn,
        \DateTimeImmutable $dueOn,
        ?\DateTimeImmutable $returnedOn,
    ) {
        $this->copy = $copy;
        $this->member = $member;
        $this->borrowedOn = $borrowedOn;
        $this->dueOn = $dueOn;
        $this->returnedOn = $returnedOn;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCopy(): Copy
    {
        return $this->copy;
    }

    public function getMember(): Member
    {
        return $this->member;
    }

    public function getBorrowedOn(): \DateTimeImmutable
    {
        return $this->borrowedOn;
    }

    public function getDueOn(): \DateTimeImmutable
    {
        return $this->dueOn;
    }

    public function getReturnedOn(): ?\DateTimeImmutable
    {
        return $this->returnedOn;
    }

    public function getLatePenaltyCents(): int
    {
        return $this->latePenaltyCents;
    }

    public function extendUntil(\DateTimeImmutable $dueOn): void
    {
        $this->dueOn = $dueOn;
    }

    public function recordReturn(\DateTimeImmutable $returnedOn, int $dailyPenaltyCents = 0): bool
    {
        if ($this->returnedOn !== null) {
            return false;
        }
        if ($returnedOn < $this->borrowedOn) {
            throw new \InvalidArgumentException('Le retour précède l’emprunt.');
        }

        $lateDays = max(0, (int) $this->dueOn->diff($returnedOn)->format('%r%a'));
        $this->latePenaltyCents = $lateDays * $dailyPenaltyCents;
        $this->returnedOn = $returnedOn;

        return true;
    }
}
