<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SubscriptionPlanRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SubscriptionPlanRepository::class)]
#[ORM\Table(name: 'subscription_plan')]
class SubscriptionPlan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'name', type: 'string', length: 80, unique: true)]
    private string $name;

    #[ORM\Column(name: 'loan_limit', type: 'integer')]
    private int $loanLimit;

    #[ORM\Column(name: 'loan_days', type: 'integer')]
    private int $loanDays;

    public function __construct(
        string $name,
        int $loanLimit,
        int $loanDays,
    ) {
        $this->setName($name);
        $this->setLoanLimit($loanLimit);
        $this->setLoanDays($loanDays);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Le nom de la formule est obligatoire.');
        }

        $this->name = $name;
    }

    public function getLoanLimit(): int
    {
        return $this->loanLimit;
    }

    public function setLoanLimit(int $loanLimit): void
    {
        $this->loanLimit = $loanLimit;
    }

    public function getLoanDays(): int
    {
        return $this->loanDays;
    }

    public function setLoanDays(int $loanDays): void
    {
        $this->loanDays = $loanDays;
    }
}
