<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('moved_at')) {
            $this->merge(['moved_at' => now()->format('Y-m-d\TH:i')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->whereNull('deleted_at')],
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'reference_no' => ['nullable', 'string', 'max:100', 'unique:stock_movements,reference_no'],
            'note' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:100', 'unique:stock_movements,idempotency_key'],
            'moved_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Pilih barang terlebih dahulu.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'customer_id.required' => 'Pilih customer/PT terlebih dahulu.',
            'customer_id.exists' => 'Customer tidak ditemukan.',
            'type.required' => 'Jenis mutasi wajib dipilih.',
            'type.in' => 'Jenis mutasi harus masuk (in) atau keluar (out).',
            'quantity.required' => 'Jumlah wajib diisi.',
            'quantity.integer' => 'Jumlah harus berupa angka bulat.',
            'quantity.min' => 'Jumlah minimal 1.',
            'reference_no.unique' => 'Nomor referensi sudah pernah digunakan.',
            'idempotency_key.unique' => 'Transaksi ini sudah pernah diproses.',
            'moved_at.date' => 'Tanggal mutasi tidak valid.',
        ];
    }
}
