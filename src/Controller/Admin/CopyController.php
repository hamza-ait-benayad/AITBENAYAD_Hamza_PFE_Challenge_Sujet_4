<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Copy;
use App\Form\Admin\CopyType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/copy', name: 'admin_copy_')]
final class CopyController extends AbstractResourceController
{
    protected const ENTITY = Copy::class;
    protected const FORM = CopyType::class;
    protected const RESOURCE = 'admin_copy';

    protected function createRecord(array $data): Copy
    {
        return new Copy(
            $data['edition'],
            $data['branch'],
            $data['barcode'],
            $data['conditionStatus'],
        );
    }
}
