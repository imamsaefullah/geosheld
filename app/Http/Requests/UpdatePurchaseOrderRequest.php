<?php

namespace App\Http\Requests;

use App\Models\PurchaseOrder;
use Illuminate\Validation\Rule;

class UpdatePurchaseOrderRequest extends StorePurchaseOrderRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $purchaseOrder = $this->route('purchaseOrder');

        return array_merge(parent::rules(), [
            'po_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('purchase_orders', 'po_no')->ignore(
                    $purchaseOrder instanceof PurchaseOrder ? $purchaseOrder->getKey() : $purchaseOrder
                ),
            ],
        ]);
    }
}
