<?php

namespace App\Http\Requests;

use App\Models\Payment;
use App\Support\NumberInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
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
        if (is_string($this->input('payment_no'))) {
            $paymentNo = trim((string) $this->input('payment_no'));
            $this->merge(['payment_no' => $paymentNo === '' ? null : $paymentNo]);
        }

        if ($this->has('amount')) {
            $this->merge(['amount' => NumberInput::normalize($this->input('amount'))]);
        }

        $allocations = $this->input('allocations');

        if (! is_array($allocations)) {
            $allocations = [];
        }

        foreach ($allocations as $index => $allocation) {
            if (! is_array($allocation)) {
                unset($allocations[$index]);

                continue;
            }

            $target = trim((string) ($allocation['target'] ?? ''));
            $rawAmount = $allocation['amount'] ?? '';

            $allocations[$index] = [
                'target' => $target === '' ? null : $target,
                'amount' => is_string($rawAmount) && trim($rawAmount) === ''
                    ? null
                    : NumberInput::normalize($rawAmount),
            ];
        }

        $this->merge(['allocations' => array_values($allocations)]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_no' => ['nullable', 'string', 'max:100', 'unique:payments,payment_no'],
            'payment_date' => ['required', 'date'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'customer_name' => ['required', 'string', 'max:255'],
            'bank_code' => ['nullable', 'string', Rule::in(array_keys(Payment::BANKS))],
            'method' => ['required', 'string', Rule::in(array_keys(Payment::METHODS))],
            'reference_no' => ['nullable', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999.99'],
            'note' => ['nullable', 'string', 'max:2000'],
            'allocations' => ['nullable', 'array', 'max:100'],
            'allocations.*.target' => ['nullable', 'string', 'max:60'],
            'allocations.*.amount' => ['nullable', 'numeric', 'gt:0', 'max:999999999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_no.unique' => 'No. pembayaran sudah digunakan.',
            'payment_date.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_date.date' => 'Tanggal pembayaran tidak valid.',
            'customer_id.exists' => 'Customer yang dipilih tidak ditemukan.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'bank_code.in' => 'Bank sumber dana tidak valid.',
            'method.required' => 'Metode pembayaran wajib diisi.',
            'method.in' => 'Metode pembayaran tidak valid.',
            'amount.required' => 'Jumlah pembayaran wajib diisi.',
            'amount.numeric' => 'Jumlah pembayaran harus berupa angka.',
            'amount.gt' => 'Jumlah pembayaran harus lebih dari 0.',
            'allocations.array' => 'Format alokasi tidak valid.',
            'allocations.*.amount.numeric' => 'Nominal alokasi harus berupa angka.',
            'allocations.*.amount.gt' => 'Nominal alokasi harus lebih dari 0.',
        ];
    }
}
