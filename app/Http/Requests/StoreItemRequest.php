<?php

namespace App\Http\Requests;

use App\Support\NumberInput;
use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $secondaryUnit = trim((string) $this->input('secondary_unit', ''));
        $factor = NumberInput::normalize($this->input('conversion_factor', ''));

        $this->merge([
            'secondary_unit' => $secondaryUnit === '' ? null : $secondaryUnit,
            'conversion_factor' => $factor === '' ? null : $factor,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:100', 'unique:items,sku'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:50'],
            'secondary_unit' => ['nullable', 'required_with:conversion_factor', 'string', 'max:50'],
            'conversion_factor' => ['nullable', 'required_with:secondary_unit', 'numeric', 'gt:0', 'max:999999999.999'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'opening_stock' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.required' => 'SKU wajib diisi.',
            'sku.unique' => 'SKU sudah digunakan oleh barang lain.',
            'name.required' => 'Nama barang wajib diisi.',
            'unit.required' => 'Satuan wajib diisi.',
            'secondary_unit.required_with' => 'Satuan konversi wajib diisi jika nilai konversi diisi.',
            'conversion_factor.required_with' => 'Nilai konversi wajib diisi jika satuan konversi diisi.',
            'conversion_factor.numeric' => 'Nilai konversi harus berupa angka.',
            'conversion_factor.gt' => 'Nilai konversi harus lebih dari 0.',
            'min_stock.required' => 'Stok minimum wajib diisi.',
            'min_stock.min' => 'Stok minimum tidak boleh negatif.',
            'opening_stock.min' => 'Stok awal tidak boleh negatif.',
        ];
    }
}
