<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'transfer')]
class Transfer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'copy_id', nullable: false)]
        public Copy $copy,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'origin_id', nullable: false)]
        public Branch $origin,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'destination_id', nullable: false)]
        public Branch $destination,

        #[ORM\Column(name: 'sent_on', type: 'date_immutable')]
        public \DateTimeImmutable $sentOn,

        #[ORM\Column(name: 'received_on', type: 'date_immutable', nullable: true)]
        public ?\DateTimeImmutable $receivedOn,
    ) {
    }
}
