<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\SubscriptionPlan;
use App\Form\Admin\SubscriptionPlanType;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/subscription-plan', name: 'admin_subscription_plan_')]
final class SubscriptionPlanController extends AbstractResourceController
{
    protected const ENTITY = SubscriptionPlan::class;
    protected const FORM = SubscriptionPlanType::class;
    protected const RESOURCE = 'admin_subscription_plan';

    protected function createRecord(array $data): SubscriptionPlan
    {
        return new SubscriptionPlan($data['name'], $data['loanLimit'], $data['loanDays']);
    }
}
