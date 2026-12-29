<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends StoreInvoiceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $invoice = $this->route('invoice');

        return array_merge(parent::rules(), [
            'invoice_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('invoices', 'invoice_no')->ignore($invoice instanceof Invoice ? $invoice->getKey() : $invoice),
            ],
        ]);
    }
}
