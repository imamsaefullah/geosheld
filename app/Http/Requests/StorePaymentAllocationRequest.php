<?php

namespace App\Http\Requests;

use App\Support\NumberInput;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('amount')) {
            $this->merge(['amount' => NumberInput::normalize($this->input('amount'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target' => ['required', 'string', 'regex:/^(invoice|pi):\d+$/'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target.required' => 'Pilih invoice atau PI tujuan alokasi.',
            'target.regex' => 'Dokumen tujuan alokasi tidak valid.',
            'amount.required' => 'Nominal alokasi wajib diisi.',
            'amount.numeric' => 'Nominal alokasi harus berupa angka.',
            'amount.gt' => 'Nominal alokasi harus lebih dari 0.',
        ];
    }
}
