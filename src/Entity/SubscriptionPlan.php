<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'subscription_plan')]
class SubscriptionPlan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column(name: 'name', type: 'string', length: 80, unique: true)]
        public string $name,

        #[ORM\Column(name: 'loan_limit', type: 'integer')]
        public int $loanLimit,

        #[ORM\Column(name: 'loan_days', type: 'integer')]
        public int $loanDays,
    ) {
    }
}
