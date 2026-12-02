<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CopyCondition;
use App\Repository\CopyRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CopyRepository::class)]
#[ORM\Table(name: 'copy')]
class Copy
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'edition_id', nullable: false)]
    private Edition $edition;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'branch_id', nullable: false)]
    private Branch $branch;

    #[ORM\Column(name: 'barcode', type: 'string', length: 40, unique: true)]
    private string $barcode;

    #[ORM\Column(name: 'condition_status', type: 'string', length: 20, enumType: CopyCondition::class)]
    private CopyCondition $conditionStatus;

    public function __construct(
        Edition $edition,
        Branch $branch,
        string $barcode,
        CopyCondition $conditionStatus,
    ) {
        $this->setEdition($edition);
        $this->setBranch($branch);
        $this->setBarcode($barcode);
        $this->setConditionStatus($conditionStatus);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): Edition
    {
        return $this->edition;
    }

    public function setEdition(Edition $edition): void
    {
        $this->edition = $edition;
    }

    public function getBranch(): Branch
    {
        return $this->branch;
    }

    public function setBranch(Branch $branch): void
    {
        $this->branch = $branch;
    }

    public function getBarcode(): string
    {
        return $this->barcode;
    }

    public function setBarcode(string $barcode): void
    {
        $barcode = trim($barcode);
        if ($barcode === '') {
            throw new \InvalidArgumentException('Le code-barres est obligatoire.');
        }

        $this->barcode = $barcode;
    }

    public function getConditionStatus(): CopyCondition
    {
        return $this->conditionStatus;
    }

    public function setConditionStatus(CopyCondition $conditionStatus): void
    {
        $this->conditionStatus = $conditionStatus;
    }
}
