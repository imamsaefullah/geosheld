<?php

namespace App\Http\Requests;

use App\Models\CashEntry;
use App\Support\NumberInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCashEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('entry_no'))) {
            $entryNo = trim((string) $this->input('entry_no'));
            $this->merge(['entry_no' => $entryNo === '' ? null : $entryNo]);
        }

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
            'entry_no' => ['nullable', 'string', 'max:100', 'unique:cash_entries,entry_no'],
            'entry_date' => ['required', 'date'],
            'type' => ['required', 'string', Rule::in(array_keys(CashEntry::TYPES))],
            'category' => ['nullable', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999999.99'],
            'method' => ['required', 'string', Rule::in(array_keys(CashEntry::METHODS))],
            'bank_code' => ['nullable', 'string', Rule::in(array_keys(CashEntry::BANKS))],
            'reference_no' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'entry_no.unique' => 'No. entri kas sudah digunakan.',
            'entry_date.required' => 'Tanggal wajib diisi.',
            'entry_date.date' => 'Tanggal tidak valid.',
            'type.required' => 'Jenis kas wajib dipilih.',
            'type.in' => 'Jenis kas tidak valid.',
            'description.required' => 'Keterangan wajib diisi.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.numeric' => 'Jumlah harus berupa angka.',
            'amount.gt' => 'Jumlah harus lebih dari 0.',
            'method.required' => 'Metode wajib dipilih.',
            'method.in' => 'Metode tidak valid.',
            'bank_code.in' => 'Bank tidak valid.',
        ];
    }
}
