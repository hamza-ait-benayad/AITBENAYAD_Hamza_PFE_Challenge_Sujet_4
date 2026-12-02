<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Member;
use App\Form\Admin\MemberType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/member', name: 'admin_member_')]
final class MemberController extends AbstractResourceController
{
    protected const ENTITY = Member::class;
    protected const FORM = MemberType::class;
    protected const RESOURCE = 'admin_member';

    protected function createRecord(array $data): Member
    {
        return new Member(
            $data['plan'],
            $data['fullName'],
            $data['email'],
            $data['joinedOn'],
        );
    }
}
