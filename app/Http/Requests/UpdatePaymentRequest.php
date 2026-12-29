<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends StorePaymentRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $payment = $this->route('payment');

        return array_merge(parent::rules(), [
            'payment_no' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('payments', 'payment_no')->ignore($payment instanceof Payment ? $payment->getKey() : $payment),
            ],
        ]);
    }
}
