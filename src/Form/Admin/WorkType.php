<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Enum\DocumentFormat;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;

final class WorkType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::text($builder, 'title', 'Titre', 200);
        self::enum($builder, 'format', 'Support', DocumentFormat::class);
        $builder->add('summary', TextareaType::class, ['label' => 'Résumé', 'required' => false, 'empty_data' => null]);
    }
}
