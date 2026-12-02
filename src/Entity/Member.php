<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'library_member')]
class Member
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'plan_id', nullable: false)]
        public SubscriptionPlan $plan,

        #[ORM\Column(name: 'full_name', type: 'string', length: 150)]
        public string $fullName,

        #[ORM\Column(name: 'email', type: 'string', length: 180, unique: true)]
        public string $email,

        #[ORM\Column(name: 'joined_on', type: 'date_immutable')]
        public \DateTimeImmutable $joinedOn,
    ) {
    }
}
