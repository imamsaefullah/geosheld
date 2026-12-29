<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrintSenderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'company_name' => $this->cleanText($this->input('company_name')),
            'address' => $this->cleanText($this->input('address')),
            'attention' => $this->cleanText($this->input('attention')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:2000'],
            'attention' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_name.required' => 'Nama perusahaan pengirim wajib diisi.',
            'company_name.max' => 'Nama perusahaan pengirim terlalu panjang.',
            'address.required' => 'Alamat pengirim wajib diisi.',
            'address.max' => 'Alamat pengirim terlalu panjang.',
            'attention.max' => 'Nama pengirim (UP) terlalu panjang.',
        ];
    }

    private function cleanText(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
