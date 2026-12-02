<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Work;
use App\Form\Admin\WorkType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/work', name: 'admin_work_')]
final class WorkController extends AbstractResourceController
{
    protected const ENTITY = Work::class;
    protected const FORM = WorkType::class;
    protected const RESOURCE = 'admin_work';

    protected function createRecord(array $data): Work
    {
        return new Work($data['title'], $data['format'], $data['summary']);
    }
}
