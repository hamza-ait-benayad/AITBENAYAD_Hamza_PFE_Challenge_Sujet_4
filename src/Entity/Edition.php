<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\EditionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EditionRepository::class)]
#[ORM\Table(name: 'edition')]
class Edition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'work_id', nullable: false)]
    private Work $work;

    #[ORM\Column(name: 'publisher', type: 'string', length: 120)]
    private string $publisher;

    #[ORM\Column(name: 'publication_year', type: 'integer')]
    private int $publicationYear;

    #[ORM\Column(name: 'isbn', type: 'string', length: 13, unique: true, nullable: true)]
    private ?string $isbn;

    #[ORM\Column(name: 'cover_url', length: 255, nullable: true)]
    private ?string $coverUrl;

    public function __construct(
        Work $work,
        string $publisher,
        int $publicationYear,
        ?string $isbn,
        ?string $coverUrl = null,
    ) {
        $this->setWork($work);
        $this->setPublisher($publisher);
        $this->setPublicationYear($publicationYear);
        $this->setIsbn($isbn);
        $this->coverUrl = $coverUrl;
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

    public function getPublisher(): string
    {
        return $this->publisher;
    }

    public function setPublisher(string $publisher): void
    {
        $publisher = trim($publisher);
        if ($publisher === '') {
            throw new \InvalidArgumentException('L’éditeur est obligatoire.');
        }

        $this->publisher = $publisher;
    }

    public function getPublicationYear(): int
    {
        return $this->publicationYear;
    }

    public function setPublicationYear(int $publicationYear): void
    {
        $this->publicationYear = $publicationYear;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function getCoverUrl(): ?string
    {
        return $this->coverUrl;
    }

    public function setIsbn(?string $isbn): void
    {
        $this->isbn = $isbn;
    }
}
