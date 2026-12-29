<?php

namespace App\Http\Requests;

use App\Support\NumberInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('po_no'))) {
            $poNo = trim((string) $this->input('po_no'));
            $this->merge(['po_no' => $poNo === '' ? null : $poNo]);
        }

        if ($this->has('ppn_rate')) {
            $this->merge(['ppn_rate' => NumberInput::normalize($this->input('ppn_rate'))]);
        }

        $items = $this->input('items');

        if (is_array($items)) {
            foreach ($items as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                foreach (['quantity', 'unit_price'] as $field) {
                    if (array_key_exists($field, $item)) {
                        $items[$index][$field] = NumberInput::normalize($item[$field]);
                    }
                }
            }

            $this->merge(['items' => $items]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'po_no' => ['nullable', 'string', 'max:100', 'unique:purchase_orders,po_no'],
            'po_date' => ['required', 'date'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_npwp' => ['nullable', 'string', 'max:64'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'ppn_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'signer_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.unit' => ['required', 'string', 'max:50'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'po_no.unique' => 'No. PO masuk sudah digunakan.',
            'po_date.required' => 'Tanggal PO masuk wajib diisi.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'ppn_rate.required' => 'Tarif PPN wajib diisi.',
            'ppn_rate.max' => 'Tarif PPN maksimal 100%.',
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.min' => 'Tambahkan minimal satu barang.',
            'items.*.description.required' => 'Jenis barang wajib diisi.',
            'items.*.quantity.required' => 'Qty wajib diisi.',
            'items.*.quantity.numeric' => 'Qty harus berupa angka.',
            'items.*.quantity.gt' => 'Qty harus lebih dari 0.',
            'items.*.unit.required' => 'Satuan wajib diisi.',
            'items.*.unit_price.required' => 'Harga wajib diisi.',
            'items.*.unit_price.numeric' => 'Harga harus berupa angka.',
            'items.*.unit_price.min' => 'Harga tidak boleh negatif.',
        ];
    }
}
