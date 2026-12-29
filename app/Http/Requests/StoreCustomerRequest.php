<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'npwp' => ['required', 'string', 'max:32', 'unique:customers,npwp'],
            'address' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama PT/customer wajib diisi.',
            'name.max' => 'Nama PT/customer terlalu panjang.',
            'npwp.required' => 'NPWP wajib diisi.',
            'npwp.max' => 'NPWP terlalu panjang.',
            'npwp.unique' => 'NPWP sudah terdaftar untuk customer lain.',
            'address.required' => 'Alamat wajib diisi.',
            'address.max' => 'Alamat terlalu panjang.',
        ];
    }
}
