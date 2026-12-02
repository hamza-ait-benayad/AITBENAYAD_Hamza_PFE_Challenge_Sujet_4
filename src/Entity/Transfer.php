<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\TransferRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TransferRepository::class)]
#[ORM\Table(name: 'transfer')]
class Transfer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'copy_id', nullable: false)]
    private Copy $copy;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'origin_id', nullable: false)]
    private Branch $origin;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'destination_id', nullable: false)]
    private Branch $destination;

    #[ORM\Column(name: 'sent_on', type: 'date_immutable')]
    private \DateTimeImmutable $sentOn;

    #[ORM\Column(name: 'received_on', type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $receivedOn;

    public function __construct(
        Copy $copy,
        Branch $origin,
        Branch $destination,
        \DateTimeImmutable $sentOn,
        ?\DateTimeImmutable $receivedOn,
    ) {
        $this->setCopy($copy);
        $this->setOrigin($origin);
        $this->setDestination($destination);
        $this->setSentOn($sentOn);
        $this->setReceivedOn($receivedOn);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCopy(): Copy
    {
        return $this->copy;
    }

    public function setCopy(Copy $copy): void
    {
        $this->copy = $copy;
    }

    public function getOrigin(): Branch
    {
        return $this->origin;
    }

    public function setOrigin(Branch $origin): void
    {
        $this->origin = $origin;
    }

    public function getDestination(): Branch
    {
        return $this->destination;
    }

    public function setDestination(Branch $destination): void
    {
        $this->destination = $destination;
    }

    public function getSentOn(): \DateTimeImmutable
    {
        return $this->sentOn;
    }

    public function setSentOn(\DateTimeImmutable $sentOn): void
    {
        $this->sentOn = $sentOn;
    }

    public function getReceivedOn(): ?\DateTimeImmutable
    {
        return $this->receivedOn;
    }

    public function setReceivedOn(?\DateTimeImmutable $receivedOn): void
    {
        $this->receivedOn = $receivedOn;
    }
}
