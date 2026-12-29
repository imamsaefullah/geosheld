<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use App\Support\NumberInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalisasi angka berformat Indonesia sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('invoice_no'))) {
            $invoiceNo = trim((string) $this->input('invoice_no'));
            $this->merge(['invoice_no' => $invoiceNo === '' ? null : $invoiceNo]);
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

                // Nilai ini berasal dari input tersembunyi berformat numerik standar
                // (mis. 1.125 berarti desimal), jadi jangan dinormalisasi sebagai format ribuan.
                foreach (['base_quantity', 'conversion_factor'] as $field) {
                    if (! array_key_exists($field, $item)) {
                        continue;
                    }

                    $value = $item[$field];

                    if (is_string($value)) {
                        $value = trim($value);
                        $items[$index][$field] = $value === '' ? null : $value;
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
            'proforma_invoice_id' => ['nullable', 'integer', Rule::exists('proforma_invoices', 'id')],
            'invoice_type' => ['nullable', 'string', Rule::in([Invoice::TYPE_FULL, Invoice::TYPE_DP, Invoice::TYPE_SETTLEMENT])],
            'invoice_no' => ['nullable', 'string', 'max:100', 'unique:invoices,invoice_no'],
            'invoice_date' => ['required', 'date'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('purchase_orders', 'id')],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_npwp' => ['nullable', 'string', 'max:64'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'po_no' => ['nullable', 'string', 'max:100'],
            'pi_no' => ['nullable', 'string', 'max:100'],
            'delivery_note_no' => ['nullable', 'string', 'max:100'],
            'ppn_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'signer_name' => ['nullable', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', Rule::in(array_keys(Invoice::BANKS))],
            'payment_status' => ['nullable', 'string', Rule::in([Invoice::PAYMENT_UNPAID, Invoice::PAYMENT_PAID])],
            'paid_at' => ['nullable', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.unit' => ['required', 'string', 'max:50'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'items.*.stock_movement_id' => ['nullable', 'integer', 'exists:stock_movements,id'],
            'items.*.base_quantity' => ['nullable', 'numeric', 'gt:0', 'max:999999999.999'],
            'items.*.base_unit' => ['nullable', 'string', 'max:50'],
            'items.*.conversion_unit' => ['nullable', 'string', 'max:50'],
            'items.*.conversion_factor' => ['nullable', 'numeric', 'gt:0', 'max:999999999.999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_no.unique' => 'No. invoice sudah digunakan.',
            'bank_code.in' => 'Rekening penerimaan yang dipilih tidak valid.',
            'invoice_type.in' => 'Jenis invoice tidak valid.',
            'proforma_invoice_id.exists' => 'PI rujukan tidak ditemukan.',
            'payment_status.in' => 'Status pembayaran tidak valid.',
            'paid_at.date' => 'Tanggal pembayaran tidak valid.',
            'invoice_date.required' => 'Tanggal invoice wajib diisi.',
            'invoice_date.date' => 'Tanggal invoice tidak valid.',
            'customer_id.exists' => 'Customer yang dipilih tidak ditemukan.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'ppn_rate.required' => 'Tarif PPN wajib diisi.',
            'ppn_rate.numeric' => 'Tarif PPN harus berupa angka.',
            'ppn_rate.min' => 'Tarif PPN tidak boleh negatif.',
            'ppn_rate.max' => 'Tarif PPN maksimal 100%.',
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.min' => 'Tambahkan minimal satu barang.',
            'items.max' => 'Maksimal 100 baris barang dalam satu invoice.',
            'items.*.description.required' => 'Jenis barang wajib diisi.',
            'items.*.quantity.required' => 'Qty wajib diisi.',
            'items.*.quantity.numeric' => 'Qty harus berupa angka.',
            'items.*.quantity.gt' => 'Qty harus lebih dari 0.',
            'items.*.unit.required' => 'Satuan wajib diisi.',
            'items.*.unit_price.required' => 'Harga wajib diisi.',
            'items.*.unit_price.numeric' => 'Harga harus berupa angka.',
            'items.*.unit_price.min' => 'Harga tidak boleh negatif.',
            'items.*.stock_movement_id.exists' => 'Referensi surat jalan yang dipilih tidak ditemukan.',
            'items.*.base_quantity.numeric' => 'Qty dasar harus berupa angka.',
            'items.*.base_quantity.gt' => 'Qty dasar harus lebih dari 0.',
            'items.*.conversion_factor.numeric' => 'Nilai konversi harus berupa angka.',
            'items.*.conversion_factor.gt' => 'Nilai konversi harus lebih dari 0.',
        ];
    }
}
