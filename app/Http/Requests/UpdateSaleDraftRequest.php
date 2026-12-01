<?php

namespace App\Http\Requests;

use App\Models\Venta;

class UpdateSaleDraftRequest extends StoreSaleRequest
{
    public function authorize(): bool
    {
        $sale = $this->route('sale');

        return $sale instanceof Venta
            && ($this->user()?->can('editDraft', $sale) ?? false);
    }
}
