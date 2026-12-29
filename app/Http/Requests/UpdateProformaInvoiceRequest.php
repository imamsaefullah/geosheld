<?php

namespace App\Http\Requests;

use App\Models\ProformaInvoice;
use Illuminate\Validation\Rule;

class UpdateProformaInvoiceRequest extends StoreProformaInvoiceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $proformaInvoice = $this->route('proformaInvoice');

        return array_merge(parent::rules(), [
            'pi_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('proforma_invoices', 'pi_no')->ignore(
                    $proformaInvoice instanceof ProformaInvoice ? $proformaInvoice->getKey() : $proformaInvoice
                ),
            ],
        ]);
    }
}
