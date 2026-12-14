<?php

namespace App\Policies;

use App\Models\ShippingAgency;
use App\Models\User;

class ShippingAgencyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_shipping_agency');
    }

    public function view(User $user, ShippingAgency $agency): bool
    {
        return $user->can('view_shipping_agency');
    }

    public function create(User $user): bool
    {
        return $user->can('create_shipping_agency');
    }

    public function update(User $user, ShippingAgency $agency): bool
    {
        return $user->can('update_shipping_agency');
    }

    public function delete(User $user, ShippingAgency $agency): bool
    {
        return $user->can('delete_shipping_agency');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_shipping_agency');
    }

    public function restore(User $user, ShippingAgency $agency): bool
    {
        return $user->can('restore_shipping_agency');
    }

    public function restoreAny(User $user): bool
    {
        return $user->can('restore_shipping_agency');
    }

    public function forceDelete(User $user, ShippingAgency $agency): bool
    {
        return $user->can('force_delete_shipping_agency');
    }

    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_shipping_agency');
    }
}
