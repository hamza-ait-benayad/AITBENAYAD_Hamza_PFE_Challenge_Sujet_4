<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ContributionRole;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'contribution')]
class Contribution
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
        #[ORM\JoinColumn(name: 'contributor_id', nullable: false)]
        public Contributor $contributor,

        #[ORM\Column(name: 'role', type: 'string', length: 30, enumType: ContributionRole::class)]
        public ContributionRole $role,
    ) {
    }
}
