<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CopyCondition;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'copy')]
class Copy
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'edition_id', nullable: false)]
        public Edition $edition,

        #[ORM\ManyToOne]
        #[ORM\JoinColumn(name: 'branch_id', nullable: false)]
        public Branch $branch,

        #[ORM\Column(name: 'barcode', type: 'string', length: 40, unique: true)]
        public string $barcode,

        #[ORM\Column(name: 'condition_status', type: 'string', length: 20, enumType: CopyCondition::class)]
        public CopyCondition $conditionStatus,
    ) {
    }
}
