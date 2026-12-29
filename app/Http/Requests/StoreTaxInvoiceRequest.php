<?php

namespace App\Http\Requests;

use App\Models\TaxInvoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('tax_invoice_no'))) {
            $no = trim((string) $this->input('tax_invoice_no'));
            $this->merge(['tax_invoice_no' => $no === '' ? null : $no]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proforma_invoice_id' => ['required', 'integer', Rule::exists('proforma_invoices', 'id')],
            'type' => ['required', 'string', Rule::in([TaxInvoice::TYPE_DP, TaxInvoice::TYPE_SETTLEMENT, TaxInvoice::TYPE_FULL])],
            'tax_invoice_no' => ['required', 'string', 'max:100', 'unique:tax_invoices,tax_invoice_no'],
            'tax_invoice_date' => ['required', 'date'],
            'customer_npwp' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proforma_invoice_id.required' => 'PI rujukan wajib dipilih.',
            'proforma_invoice_id.exists' => 'PI rujukan tidak ditemukan.',
            'type.required' => 'Jenis Faktur Pajak wajib dipilih.',
            'type.in' => 'Jenis Faktur Pajak tidak valid.',
            'tax_invoice_no.required' => 'Nomor Faktur Pajak wajib diisi.',
            'tax_invoice_no.unique' => 'Nomor Faktur Pajak sudah pernah dicatat.',
            'tax_invoice_date.required' => 'Tanggal Faktur Pajak wajib diisi.',
            'tax_invoice_date.date' => 'Tanggal Faktur Pajak tidak valid.',
        ];
    }
}
