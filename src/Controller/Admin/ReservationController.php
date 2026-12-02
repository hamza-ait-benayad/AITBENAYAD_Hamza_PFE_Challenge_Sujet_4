<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Form\Admin\ReservationType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reservation', name: 'admin_reservation_')]
final class ReservationController extends AbstractResourceController
{
    protected const ENTITY = Reservation::class;
    protected const FORM = ReservationType::class;
    protected const RESOURCE = 'admin_reservation';

    protected function createRecord(array $data): Reservation
    {
        return new Reservation(
            $data['work'],
            $data['member'],
            $data['pickupBranch'],
            $data['requestedOn'],
            $data['status'],
        );
    }
}
