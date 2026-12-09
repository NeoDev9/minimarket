<?php

namespace App\Http\Requests;

use App\Models\Venta;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Venta::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tiendaId = $this->user()->tienda_id;

        return [
            'customer_document_type' => ['nullable', Rule::in(['0', '1', '4', '6', '7'])],
            'customer_document' => ['nullable', 'string', 'max:20'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(['draft', 'pending', 'paid'])],
            'metodo_pago' => ['nullable', Rule::in(Venta::METODOS_PAGO)],
            'document_type' => ['nullable', Rule::in(['factura', 'boleta'])],
            'currency' => ['nullable', Rule::in(['PEN', 'USD'])],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'payment_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')
                    ->where('tienda_id', $tiendaId)
                    ->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $documentoIngresado = trim((string) $this->input('customer_document'));
        $tipoDocumento = $this->input('customer_document_type');

        if ($documentoIngresado === '') {
            $tipoDocumento = null;
        } elseif (blank($tipoDocumento)) {
            $soloDigitos = preg_replace('/\D+/', '', $documentoIngresado) ?? '';
            $tipoDocumento = match (strlen($soloDigitos)) {
                8 => '1',
                11 => '6',
                default => '0',
            };
        }

        $documento = in_array($tipoDocumento, ['1', '6'], true)
            ? preg_replace('/\D+/', '', $documentoIngresado)
            : preg_replace('/[^A-Z0-9]+/i', '', strtoupper($documentoIngresado));

        $this->merge([
            'customer_document' => filled($documento) ? $documento : null,
            'customer_document_type' => $tipoDocumento,
            'currency' => $this->input('currency', 'PEN'),
        ]);
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $documento = (string) $this->input('customer_document');
                $tipoDocumento = (string) $this->input('customer_document_type');

                if ($tipoDocumento === '1' && strlen($documento) !== 8) {
                    $validator->errors()->add('customer_document', 'El DNI debe tener 8 dígitos.');
                }

                if ($tipoDocumento === '6' && strlen($documento) !== 11) {
                    $validator->errors()->add('customer_document', 'El RUC debe tener 11 dígitos.');
                }

                if ($this->input('document_type') === 'factura') {
                    if ($tipoDocumento !== '6' || strlen($documento) !== 11) {
                        $validator->errors()->add(
                            'customer_document',
                            'Para emitir una factura se requiere RUC de 11 dígitos.',
                        );
                    }

                    if (blank($this->input('customer_name'))) {
                        $validator->errors()->add(
                            'customer_name',
                            'La razón social es obligatoria para la factura.',
                        );
                    }
                }

                if ($this->input('currency') === 'USD' && blank($this->input('exchange_rate'))) {
                    $validator->errors()->add(
                        'exchange_rate',
                        'El tipo de cambio es obligatorio para ventas en dólares.',
                    );
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.required' => 'El estado es requerido.',
            'status.in' => 'El estado debe ser borrador, pendiente o pagado.',
            'customer_document_type.in' => 'El tipo de documento del cliente no es válido.',
            'document_type.in' => 'El comprobante debe ser factura o boleta.',
            'currency.in' => 'La moneda debe ser PEN o USD.',
            'exchange_rate.gt' => 'El tipo de cambio debe ser mayor a cero.',
            'invoice_date.required' => 'La fecha de emisión es requerida.',
            'items.required' => 'Debes agregar al menos un producto a la venta.',
            'items.min' => 'Debes agregar al menos un producto a la venta.',
            'items.*.product_id.exists' => 'El producto seleccionado no existe.',
            'items.*.quantity.min' => 'La cantidad debe ser al menos 1.',
            'items.*.discount.min' => 'El descuento no puede ser negativo.',
        ];
    }
}
