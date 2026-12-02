<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Enum\CopyCondition;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;

final class LoanReturnType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::date($builder, 'returnedOn', 'Date du retour ou du constat de perte');
        $builder->add('condition', EnumType::class, [
            'class' => CopyCondition::class,
            'label' => 'État de l’exemplaire',
            'choice_label' => static fn (CopyCondition $condition): string => $condition->label(),
            'placeholder' => 'Conserver l’état actuel',
            'required' => false,
            'invalid_message' => 'Choisissez un état de la liste.',
        ]);
    }
}
