<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ReservationStatus;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reservation')]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'work_id', nullable: false)]
        public Work $work,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'member_id', nullable: false)]
        public Member $member,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'pickup_branch_id', nullable: false)]
        public Branch $pickupBranch,

        #[ORM\Column(name: 'requested_on', type: 'date_immutable')]
        public \DateTimeImmutable $requestedOn,

        #[ORM\Column(name: 'status', type: 'string', length: 20, enumType: ReservationStatus::class)]
        public ReservationStatus $status,
    ) {
    }
}
