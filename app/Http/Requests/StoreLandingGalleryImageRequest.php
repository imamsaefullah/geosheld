<?php

namespace App\Http\Requests;

use App\Models\LandingImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLandingGalleryImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => $this->cleanText($this->input('title')),
            'tag' => $this->cleanText($this->input('tag')),
            'alt' => $this->cleanText($this->input('alt')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'title' => ['required', 'string', 'max:255'],
            'tag' => ['nullable', 'string', 'max:100'],
            'alt' => ['nullable', 'string', 'max:255'],
            'layout' => ['nullable', 'string', Rule::in(array_keys(LandingImage::GALLERY_LAYOUTS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'File gambar wajib dipilih.',
            'image.image' => 'File yang dipilih harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
            'title.required' => 'Judul gambar wajib diisi.',
            'title.max' => 'Judul gambar terlalu panjang (maksimal 255 karakter).',
            'tag.max' => 'Tag gambar terlalu panjang (maksimal 100 karakter).',
            'alt.max' => 'Deskripsi gambar terlalu panjang (maksimal 255 karakter).',
            'layout.in' => 'Pilihan tata letak gambar tidak dikenali.',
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
