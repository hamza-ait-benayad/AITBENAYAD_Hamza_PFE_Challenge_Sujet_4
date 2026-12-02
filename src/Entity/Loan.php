<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'loan')]
class Loan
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
        #[ORM\JoinColumn(name: 'member_id', nullable: false)]
        public Member $member,

        #[ORM\Column(name: 'borrowed_on', type: 'date_immutable')]
        public \DateTimeImmutable $borrowedOn,

        #[ORM\Column(name: 'due_on', type: 'date_immutable')]
        public \DateTimeImmutable $dueOn,

        #[ORM\Column(name: 'returned_on', type: 'date_immutable', nullable: true)]
        public ?\DateTimeImmutable $returnedOn,
    ) {
    }
}
