<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venta;

class VentaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Venta $venta): bool
    {
        return $user->tienda_id === $venta->tienda_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function editDraft(User $user, Venta $venta): bool
    {
        return $user->tienda_id === $venta->tienda_id
            && $venta->isEditableDraft();
    }

    public function emit(User $user, Venta $venta): bool
    {
        return $user->tienda_id === $venta->tienda_id
            && $venta->estado === 'paid'
            && ! $venta->requiresCreditNote();
    }

    public function anular(User $user, Venta $venta): bool
    {
        return $user->isAdmin()
            && $user->tienda_id === $venta->tienda_id
            && $venta->canBeVoided();
    }
}
