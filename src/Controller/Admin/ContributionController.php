<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Contribution;
use App\Form\Admin\ContributionType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/contribution', name: 'admin_contribution_')]
final class ContributionController extends AbstractResourceController
{
    protected const ENTITY = Contribution::class;
    protected const FORM = ContributionType::class;
    protected const RESOURCE = 'admin_contribution';

    protected function createRecord(array $data): Contribution
    {
        return new Contribution($data['work'], $data['contributor'], $data['role']);
    }
}
