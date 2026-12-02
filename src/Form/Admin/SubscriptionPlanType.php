<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\SubscriptionPlan;
use Symfony\Component\Form\FormBuilderInterface;

final class SubscriptionPlanType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::text($builder, 'name', 'Nom', 80, constraints: [
            $this->unique(SubscriptionPlan::class, 'name', $options['record_id'], 'Ce nom de formule est déjà utilisé.'),
        ]);
        self::integer($builder, 'loanLimit', 'Nombre maximal de prêts', 0, 32767);
        self::integer($builder, 'loanDays', 'Durée du prêt (jours)', 1, 32767);
    }
}
