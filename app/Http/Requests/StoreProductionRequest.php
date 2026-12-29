<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('production_date')) {
            $this->merge(['production_date' => now()->toDateString()]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'item_id' => ['required', 'integer', Rule::exists('items', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1'],
            'production_date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:1000'],
            'idempotency_key' => ['required', 'string', 'max:100', 'unique:stock_movements,idempotency_key'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Pilih barang yang diproduksi terlebih dahulu.',
            'item_id.exists' => 'Barang tidak ditemukan.',
            'quantity.required' => 'Jumlah produksi wajib diisi.',
            'quantity.integer' => 'Jumlah produksi harus berupa angka bulat.',
            'quantity.min' => 'Jumlah produksi minimal 1.',
            'production_date.required' => 'Tanggal produksi wajib diisi.',
            'production_date.date' => 'Tanggal produksi tidak valid.',
            'production_date.before_or_equal' => 'Tanggal produksi tidak boleh melewati hari ini.',
            'note.max' => 'Catatan terlalu panjang.',
            'idempotency_key.required' => 'Kunci transaksi tidak valid.',
            'idempotency_key.unique' => 'Transaksi produksi ini sudah pernah diproses.',
        ];
    }
}
