<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DocumentFormat;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'work')]
class Work
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column(name: 'title', type: 'string', length: 200)]
        public string $title,

        #[ORM\Column(name: 'format', type: 'string', length: 20, enumType: DocumentFormat::class)]
        public DocumentFormat $format,

        #[ORM\Column(name: 'summary', type: 'text', nullable: true)]
        public ?string $summary,
    ) {
    }
}
