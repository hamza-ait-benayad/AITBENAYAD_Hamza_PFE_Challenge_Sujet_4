<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Transfer;
use App\Form\Admin\TransferType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/transfer', name: 'admin_transfer_')]
final class TransferController extends AbstractResourceController
{
    protected const ENTITY = Transfer::class;
    protected const FORM = TransferType::class;
    protected const RESOURCE = 'admin_transfer';

    protected function createRecord(array $data): Transfer
    {
        return new Transfer(
            $data['copy'],
            $data['origin'],
            $data['destination'],
            $data['sentOn'],
            $data['receivedOn'],
        );
    }
}
