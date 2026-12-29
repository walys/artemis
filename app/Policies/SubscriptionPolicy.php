<?php

namespace App\Policies;

use App\Models\Companies\CompanyUser;

class SubscriptionPolicy
{
    public function view(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_view');
    }

    public function manage(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_manage');
    }

    public function upgrade(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_upgrade');
    }

    public function downgrade(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_downgrade');
    }

    public function cancel(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_cancel');
    }

    public function reactivate(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_reactivate');
    }

    public function viewPaymentHistory(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_payment_history');
    }

    public function managePaymentMethods(CompanyUser $companyUser): bool
    {
        return $companyUser->hasPermission('laboratory_subscription_payment_methods_manage');
    }
}