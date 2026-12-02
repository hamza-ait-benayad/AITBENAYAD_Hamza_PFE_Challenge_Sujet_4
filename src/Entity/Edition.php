<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'edition')]
class Edition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'work_id', nullable: false)]
        public Work $work,

        #[ORM\Column(name: 'publisher', type: 'string', length: 120)]
        public string $publisher,

        #[ORM\Column(name: 'publication_year', type: 'integer')]
        public int $publicationYear,

        #[ORM\Column(name: 'isbn', type: 'string', length: 13, unique: true, nullable: true)]
        public ?string $isbn,
    ) {
    }
}
