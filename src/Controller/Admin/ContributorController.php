<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Contributor;
use App\Form\Admin\ContributorType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/contributor', name: 'admin_contributor_')]
final class ContributorController extends AbstractResourceController
{
    protected const ENTITY = Contributor::class;
    protected const FORM = ContributorType::class;
    protected const RESOURCE = 'admin_contributor';

    protected function createRecord(array $data): Contributor
    {
        return new Contributor($data['name']);
    }
}
