<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReservationRepository::class)]
#[ORM\Table(name: 'reservation')]
class Reservation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'work_id', nullable: false)]
    private Work $work;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'member_id', nullable: false)]
    private Member $member;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'pickup_branch_id', nullable: false)]
    private Branch $pickupBranch;

    #[ORM\Column(name: 'requested_on', type: 'date_immutable')]
    private \DateTimeImmutable $requestedOn;

    #[ORM\Column(name: 'status', type: 'string', length: 20, enumType: ReservationStatus::class)]
    private ReservationStatus $status;

    public function __construct(
        Work $work,
        Member $member,
        Branch $pickupBranch,
        \DateTimeImmutable $requestedOn,
        ReservationStatus $status,
    ) {
        $this->setWork($work);
        $this->setMember($member);
        $this->setPickupBranch($pickupBranch);
        $this->setRequestedOn($requestedOn);
        $this->setStatus($status);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWork(): Work
    {
        return $this->work;
    }

    public function setWork(Work $work): void
    {
        $this->work = $work;
    }

    public function getMember(): Member
    {
        return $this->member;
    }

    public function setMember(Member $member): void
    {
        $this->member = $member;
    }

    public function getPickupBranch(): Branch
    {
        return $this->pickupBranch;
    }

    public function setPickupBranch(Branch $pickupBranch): void
    {
        $this->pickupBranch = $pickupBranch;
    }

    public function getRequestedOn(): \DateTimeImmutable
    {
        return $this->requestedOn;
    }

    public function setRequestedOn(\DateTimeImmutable $requestedOn): void
    {
        $this->requestedOn = $requestedOn;
    }

    public function getStatus(): ReservationStatus
    {
        return $this->status;
    }

    public function setStatus(ReservationStatus $status): void
    {
        $this->status = $status;
    }
}
