<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Branch;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Enum\CopyCondition;
use Symfony\Component\Form\FormBuilderInterface;

final class CopyType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::entity($builder, 'edition', 'Édition', Edition::class);
        self::entity($builder, 'branch', 'Site', Branch::class);
        self::text($builder, 'barcode', 'Code-barres', 40, constraints: [
            $this->unique(Copy::class, 'barcode', $options['record_id'], 'Ce code-barres est déjà utilisé.'),
        ]);
        self::enum($builder, 'conditionStatus', 'État', CopyCondition::class);
    }
}
