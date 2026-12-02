<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Edition;
use App\Form\Admin\EditionType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/edition', name: 'admin_edition_')]
final class EditionController extends AbstractResourceController
{
    protected const ENTITY = Edition::class;
    protected const FORM = EditionType::class;
    protected const RESOURCE = 'admin_edition';

    protected function createRecord(array $data): Edition
    {
        return new Edition(
            $data['work'],
            $data['publisher'],
            $data['publicationYear'],
            $data['isbn'],
        );
    }
}
