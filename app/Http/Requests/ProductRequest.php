<?php

namespace App\Http\Requests;

use App\Models\Producto;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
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
        $product = $this->route('product');
        $productId = $product instanceof Producto ? $product->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category_id' => [
                'required',
                Rule::exists('categorias', 'id')->where('tienda_id', auth()->user()->tienda_id),
            ],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('productos', 'codigo_barras')
                    ->where('tienda_id', auth()->user()->tienda_id)
                    ->ignore($productId),
            ],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'tax_affectation_type' => ['required', Rule::in(['gravado', 'exonerado', 'inafecto'])],
            'unit_code' => ['required', 'string', 'size:3'],
            'tax_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'min_stock' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'is_active' => ['nullable', 'boolean'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:'.config('media.max_size', 4096),
                'dimensions:min_width=200,min_height=200,max_width=4000,max_height=4000',
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'tax_affectation_type' => $this->input('tax_affectation_type', 'gravado'),
            'unit_code' => strtoupper((string) $this->input('unit_code', 'NIU')),
            'tax_percentage' => $this->input('tax_percentage', 18),
        ]);
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del producto es requerido.',
            'name.max' => 'El nombre no puede exceder 255 caracteres.',
            'barcode.unique' => 'Este código de barras ya está registrado en otro producto.',
            'category_id.required' => 'Debe seleccionar una categoría.',
            'category_id.exists' => 'La categoría seleccionada no existe.',
            'price.required' => 'El precio es requerido.',
            'price.numeric' => 'El precio debe ser un número válido.',
            'price.min' => 'El precio no puede ser menor a 0.',
            'tax_affectation_type.required' => 'Selecciona el tipo de afectación del IGV.',
            'tax_affectation_type.in' => 'El tipo de afectación del IGV no es válido.',
            'unit_code.required' => 'La unidad de medida es requerida.',
            'unit_code.size' => 'La unidad de medida debe tener 3 caracteres.',
            'tax_percentage.required' => 'El porcentaje de IGV es requerido.',
            'stock.required' => 'El stock es requerido.',
            'stock.integer' => 'El stock debe ser un número entero.',
            'image.image' => 'El archivo debe ser una imagen válida.',
            'image.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'image.max' => 'La imagen no puede exceder 4MB.',
            'image.dimensions' => 'La imagen debe tener entre 200x200 y 4000x4000 píxeles.',
        ];
    }
}
