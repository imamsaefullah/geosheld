<?php

namespace App\Http\Requests;

use App\Models\LandingSetting;
use App\Support\LandingCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLandingSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $fields = array_keys(LandingSetting::defaults());
        $cleaned = [];

        foreach ($fields as $field) {
            $cleaned[$field] = $this->cleanText($this->input($field));
        }

        $this->merge($cleaned);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'produk' => ['nullable', 'string', Rule::in(array_keys(LandingCatalog::all()))],
            'meta_title' => ['required', 'string', 'max:255'],
            'meta_description' => ['required', 'string', 'max:1000'],
            'topbar_tagline' => ['required', 'string', 'max:255'],
            'hero_badge' => ['required', 'string', 'max:255'],
            'hero_title' => ['required', 'string', 'max:255'],
            'hero_highlight' => ['required', 'string', 'max:255'],
            'hero_lead' => ['required', 'string', 'max:2000'],
            'hero_cta_label' => ['required', 'string', 'max:100'],
            'contact_email' => ['required', 'email', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:50'],
            'contact_address' => ['required', 'string', 'max:500'],
            'contact_hours' => ['required', 'string', 'max:150'],
            'footer_description' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $labels = [
            'meta_title' => 'Judul halaman (SEO)',
            'meta_description' => 'Deskripsi halaman (SEO)',
            'topbar_tagline' => 'Tagline topbar',
            'hero_badge' => 'Label hero',
            'hero_title' => 'Judul hero',
            'hero_highlight' => 'Teks highlight hero',
            'hero_lead' => 'Deskripsi hero',
            'hero_cta_label' => 'Label tombol hero',
            'contact_email' => 'Email kontak',
            'contact_phone' => 'Nomor telepon/WhatsApp',
            'contact_address' => 'Alamat pabrik',
            'contact_hours' => 'Jam operasional',
            'footer_description' => 'Deskripsi footer',
        ];

        $messages = [
            'contact_email.email' => 'Format email kontak tidak valid.',
        ];

        foreach ($labels as $field => $label) {
            $messages["{$field}.required"] = "{$label} wajib diisi.";
            $messages["{$field}.max"] = "{$label} terlalu panjang (maksimal :max karakter).";
            $messages["{$field}.string"] = "{$label} harus berupa teks.";
        }

        return $messages;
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
