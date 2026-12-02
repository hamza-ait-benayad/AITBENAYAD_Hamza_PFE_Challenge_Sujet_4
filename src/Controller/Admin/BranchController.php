<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Branch;
use App\Form\Admin\BranchType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/branch', name: 'admin_branch_')]
final class BranchController extends AbstractResourceController
{
    protected const ENTITY = Branch::class;
    protected const FORM = BranchType::class;
    protected const RESOURCE = 'admin_branch';


    protected function createRecord(array $data): Branch
    {
        return new Branch($data['name'], $data['address']);
    }
}
