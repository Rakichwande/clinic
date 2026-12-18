<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function voidItem(User $user, Invoice $invoice): bool
    {
        return $user->is_active
            && $user->facility_id === $invoice->facility_id
            && $user->hasPermissionTo('billing.void_item');
    }
}
