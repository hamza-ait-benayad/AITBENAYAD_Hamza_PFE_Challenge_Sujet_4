<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\DocumentFormat;
use App\Repository\WorkRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WorkRepository::class)]
#[ORM\Table(name: 'work')]
class Work
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'title', type: 'string', length: 200)]
    private string $title;

    #[ORM\Column(name: 'format', type: 'string', length: 20, enumType: DocumentFormat::class)]
    private DocumentFormat $format;

    #[ORM\Column(name: 'summary', type: 'text', nullable: true)]
    private ?string $summary;

    public function __construct(
        string $title,
        DocumentFormat $format,
        ?string $summary,
    ) {
        $this->setTitle($title);
        $this->setFormat($format);
        $this->setSummary($summary);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $title = trim($title);
        if ($title === '') {
            throw new \InvalidArgumentException('Le titre est obligatoire.');
        }

        $this->title = $title;
    }

    public function getFormat(): DocumentFormat
    {
        return $this->format;
    }

    public function setFormat(DocumentFormat $format): void
    {
        $this->format = $format;
    }

    public function getSummary(): ?string
    {
        return $this->summary;
    }

    public function setSummary(?string $summary): void
    {
        $this->summary = $summary;
    }
}
