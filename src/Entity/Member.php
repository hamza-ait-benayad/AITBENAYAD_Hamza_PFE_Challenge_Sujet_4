<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\MemberRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MemberRepository::class)]
#[ORM\Table(name: 'library_member')]
class Member
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'plan_id', nullable: false)]
    private SubscriptionPlan $plan;

    #[ORM\Column(name: 'full_name', type: 'string', length: 150)]
    private string $fullName;

    #[ORM\Column(name: 'email', type: 'string', length: 180, unique: true)]
    private string $email;

    #[ORM\Column(name: 'joined_on', type: 'date_immutable')]
    private \DateTimeImmutable $joinedOn;

    public function __construct(
        SubscriptionPlan $plan,
        string $fullName,
        string $email,
        \DateTimeImmutable $joinedOn,
    ) {
        $this->setPlan($plan);
        $this->setFullName($fullName);
        $this->setEmail($email);
        $this->setJoinedOn($joinedOn);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPlan(): SubscriptionPlan
    {
        return $this->plan;
    }

    public function setPlan(SubscriptionPlan $plan): void
    {
        $this->plan = $plan;
    }

    public function getFullName(): string
    {
        return $this->fullName;
    }

    public function setFullName(string $fullName): void
    {
        $fullName = trim($fullName);
        if ($fullName === '') {
            throw new \InvalidArgumentException('Le nom de l’adhérent est obligatoire.');
        }

        $this->fullName = $fullName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $email = trim($email);
        if ($email === '') {
            throw new \InvalidArgumentException('L’adresse e-mail est obligatoire.');
        }

        $this->email = $email;
    }

    public function getJoinedOn(): \DateTimeImmutable
    {
        return $this->joinedOn;
    }

    public function setJoinedOn(\DateTimeImmutable $joinedOn): void
    {
        $this->joinedOn = $joinedOn;
    }
}
