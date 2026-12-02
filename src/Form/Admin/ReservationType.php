<?php

declare(strict_types=1);

namespace App\Form\Admin;

use App\Entity\Branch;
use App\Entity\Member;
use App\Entity\Work;
use App\Enum\ReservationStatus;
use Symfony\Component\Form\FormBuilderInterface;

final class ReservationType extends AbstractResourceType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        self::entity($builder, 'work', 'Œuvre', Work::class);
        self::entity($builder, 'member', 'Adhérent', Member::class);
        self::entity($builder, 'pickupBranch', 'Site de retrait', Branch::class);
        self::date($builder, 'requestedOn', 'Date de réservation');
        self::enum($builder, 'status', 'Statut', ReservationStatus::class);
        self::date($builder, 'readyUntil', 'À retirer avant fin de journée le', required: false, disabled: true);
    }
}
