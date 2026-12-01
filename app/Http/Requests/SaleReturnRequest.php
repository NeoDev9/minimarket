<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleReturnRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->user()->isCashier();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tiendaId = auth()->user()->tienda_id;

        return [
            'sale_id' => [
                'required',
                'integer',
                Rule::exists('ventas', 'id')
                    ->where('tienda_id', $tiendaId)
                    ->where('estado', 'paid')
                    ->where('estado_sunat', 'accepted'),
            ],
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'max:255'],
            'metodo_reembolso' => ['required', Rule::in(['efectivo', 'yape', 'plin', 'tarjeta'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('detalle_ventas', 'id'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.inventory_destination' => ['required', Rule::in(['stock', 'merma'])],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sale_id.required' => 'La venta es requerida.',
            'sale_id.exists' => 'La venta seleccionada no existe o no está pagada.',
            'return_date.required' => 'La fecha de devolución es requerida.',
            'return_date.date' => 'La fecha de devolución debe ser una fecha válida.',
            'return_date.before_or_equal' => 'La fecha de devolución no puede ser futura.',
            'reason.required' => 'Selecciona un motivo para la devolución.',
            'metodo_reembolso.in' => 'El método de reembolso no es válido.',
            'items.required' => 'Debes seleccionar al menos un producto a devolver.',
            'items.min' => 'Debes seleccionar al menos un producto a devolver.',
            'items.*.sale_item_id.required' => 'Cada ítem debe identificar la línea de venta.',
            'items.*.sale_item_id.distinct' => 'No puedes repetir una línea de venta.',
            'items.*.sale_item_id.exists' => 'La línea de venta seleccionada no existe.',
            'items.*.quantity.required' => 'La cantidad es requerida.',
            'items.*.quantity.min' => 'La cantidad debe ser al menos 1.',
            'items.*.inventory_destination.required' => 'Indica si el producto vuelve a stock o se registra como merma.',
        ];
    }

    /** @return list<array{sale_item_id: int, quantity: int, inventory_destination: string}> */
    public function returnItems(): array
    {
        $items = $this->validated('items');

        if (! is_array($items)) {
            return [];
        }

        return array_values(array_map(
            static fn (array $item): array => [
                'sale_item_id' => (int) $item['sale_item_id'],
                'quantity' => (int) $item['quantity'],
                'inventory_destination' => (string) $item['inventory_destination'],
            ],
            $items,
        ));
    }
}
