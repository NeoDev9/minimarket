<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PosCheckoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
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
            'customer_document' => ['nullable', 'string', 'max:20'],
            'customer_document_type' => ['nullable', Rule::in(['0', '1', '4', '6', '7'])],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'metodo_pago' => ['nullable', Rule::in(['efectivo', 'yape', 'plin', 'tarjeta'])],
            'document_type' => ['nullable', Rule::in(['none', 'boleta', 'factura'])],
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
        ]);
    }

    /**
     * Validate document requirements once the basic rules pass.
     */
    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $documento = (string) $this->input('customer_document');
                $tipoDocumento = (string) $this->input('customer_document_type');
                $tipo = (string) $this->input('document_type');

                if ($documento !== '' && $tipoDocumento === '1' && strlen($documento) !== 8) {
                    $validator->errors()->add(
                        'customer_document',
                        'El DNI debe tener 8 dígitos.',
                    );
                }

                if ($documento !== '' && $tipoDocumento === '6' && strlen($documento) !== 11) {
                    $validator->errors()->add('customer_document', 'El RUC debe tener 11 dígitos.');
                }

                if ($tipo === 'factura') {
                    if ($tipoDocumento !== '6' || strlen($documento) !== 11) {
                        $validator->errors()->add(
                            'customer_document',
                            'Para emitir una factura se requiere RUC de 11 dígitos.',
                        );
                    }

                    if (trim((string) $this->input('customer_name')) === '') {
                        $validator->errors()->add(
                            'customer_name',
                            'La razón social es obligatoria para la factura.',
                        );
                    }
                }
            },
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
            'amount_paid.required' => 'Ingresa el monto recibido.',
            'amount_paid.numeric' => 'El monto recibido debe ser un número.',
            'metodo_pago.required' => 'Selecciona el método de pago.',
            'metodo_pago.in' => 'El método de pago no es válido.',
            'document_type.in' => 'El comprobante debe ser boleta, factura o ninguno.',
            'customer_document_type.in' => 'El tipo de documento del cliente no es válido.',
            'items.required' => 'El carrito está vacío.',
            'items.min' => 'El carrito está vacío.',
            'items.*.product_id.exists' => 'El producto seleccionado no existe.',
            'items.*.quantity.min' => 'La cantidad debe ser al menos 1.',
        ];
    }
}
