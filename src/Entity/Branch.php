<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'branch')]
class Branch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column(name: 'name', type: 'string', length: 100)]
        public string $name,

        #[ORM\Column(name: 'address', type: 'string', length: 200)]
        public string $address,
    ) {
    }
}
