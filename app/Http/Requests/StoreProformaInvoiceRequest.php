<?php

namespace App\Http\Requests;

use App\Models\ProformaInvoice;
use App\Support\NumberInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProformaInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('pi_no'))) {
            $piNo = trim((string) $this->input('pi_no'));
            $this->merge(['pi_no' => $piNo === '' ? null : $piNo]);
        }

        foreach (['ppn_rate', 'dp_percent'] as $field) {
            if ($this->has($field)) {
                $this->merge([$field => NumberInput::normalize($this->input($field))]);
            }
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
            'pi_no' => ['nullable', 'string', 'max:100', 'unique:proforma_invoices,pi_no'],
            'pi_date' => ['required', 'date'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('purchase_orders', 'id')],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_npwp' => ['nullable', 'string', 'max:64'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'po_no' => ['nullable', 'string', 'max:100'],
            'ppn_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'dp_percent' => ['nullable', 'numeric', 'min:0', 'max:99.99'],
            'tax_invoice_mode' => ['nullable', 'string', Rule::in([ProformaInvoice::TAX_MODE_SPLIT, ProformaInvoice::TAX_MODE_FULL])],
            'signer_name' => ['nullable', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', Rule::in(array_keys(ProformaInvoice::BANKS))],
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
            'pi_no.unique' => 'No. PI sudah digunakan.',
            'pi_date.required' => 'Tanggal PI wajib diisi.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'ppn_rate.required' => 'Tarif PPN wajib diisi.',
            'ppn_rate.max' => 'Tarif PPN maksimal 100%.',
            'dp_percent.numeric' => 'Persentase DP harus berupa angka.',
            'dp_percent.min' => 'Persentase DP tidak boleh negatif.',
            'dp_percent.max' => 'Persentase DP maksimal 99,99%. Untuk pembayaran penuh gunakan Invoice Penuh.',
            'tax_invoice_mode.in' => 'Mode Faktur Pajak tidak valid.',
            'bank_code.in' => 'Rekening penerimaan yang dipilih tidak valid.',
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
