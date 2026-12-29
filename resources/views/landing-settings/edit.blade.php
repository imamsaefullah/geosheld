@extends('layouts.app')

@section('title', 'Kelola Landing Page')

@section('content')
    @php
        $inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15';
        $labelClass = 'mb-1.5 block text-sm font-medium text-slate-800';
        $errorClass = 'mt-1.5 text-xs font-medium text-rose-600';
        $hintClass = 'mt-1.5 text-xs text-slate-500';
        $isDefaultProduct = $product['slug'] === \App\Support\LandingCatalog::DEFAULT_SLUG;
        $publicUrl = $isDefaultProduct ? route('home') : route('landing.product', ['slug' => $product['slug']]);
    @endphp

    <div class="mb-4">
        <a href="{{ route('landing-admin.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 transition hover:text-sky-800">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6" />
            </svg>
            Kembali ke Daftar Landing Page
        </a>
    </div>

    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Superadmin</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Kelola Landing Page</h1>
            <p class="mt-1.5 max-w-xl text-sm text-slate-500">Atur teks untuk halaman produk <span class="font-semibold text-slate-700">{{ $product['label'] }}</span>, termasuk kontak dan footer. Setiap halaman produk memiliki pengaturan sendiri.</p>
        </div>
        <div class="flex flex-shrink-0 flex-wrap items-center gap-2.5">
            <a href="{{ \App\Support\LandingCatalog::adminUrl('landing-images.index', $product['slug']) }}" class="inline-flex h-10 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="2" />
                    <circle cx="8.5" cy="8.5" r="1.5" />
                    <path d="m21 15-5-5L5 21" />
                </svg>
                Kelola Gambar
            </a>
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="inline-flex h-10 flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 3h7v7M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5" />
                </svg>
                Lihat Landing Page
            </a>
        </div>
    </div>

    @include('landing-partials.admin-tabs', ['productMenu' => $productMenu, 'mode' => 'settings'])

    <form method="POST" action="{{ route('landing-settings.update', $isDefaultProduct ? [] : ['produk' => $product['slug']]) }}" data-submit-guard>
        @csrf
        @method('PUT')
        <input type="hidden" name="produk" value="{{ $product['slug'] }}">

        <div class="space-y-5">
            {{-- SEO & Topbar --}}
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-base font-semibold text-slate-900">1. SEO &amp; Topbar</h2>
                    <p class="mt-1 text-sm text-slate-500">Judul tab browser, deskripsi mesin pencari, dan teks bar di bagian paling atas halaman.</p>
                </div>
                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div>
                        <label for="meta_title" class="{{ $labelClass }}">Judul Halaman (SEO)</label>
                        <input id="meta_title" name="meta_title" type="text" value="{{ old('meta_title', $landing->meta_title) }}" required maxlength="255" class="{{ $inputClass }}">
                        @error('meta_title')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="meta_description" class="{{ $labelClass }}">Deskripsi Halaman (SEO)</label>
                        <textarea id="meta_description" name="meta_description" rows="2" required maxlength="1000" class="{{ $inputClass }}">{{ old('meta_description', $landing->meta_description) }}</textarea>
                        @error('meta_description')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="topbar_tagline" class="{{ $labelClass }}">Tagline Topbar</label>
                        <input id="topbar_tagline" name="topbar_tagline" type="text" value="{{ old('topbar_tagline', $landing->topbar_tagline) }}" required maxlength="255" class="{{ $inputClass }}">
                        @error('topbar_tagline')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- Hero --}}
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-base font-semibold text-slate-900">2. Bagian Hero</h2>
                    <p class="mt-1 text-sm text-slate-500">Teks pembuka yang pertama kali dilihat pengunjung.</p>
                </div>
                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                        <div>
                            <label for="hero_badge" class="{{ $labelClass }}">Label Kecil di Atas Judul</label>
                            <input id="hero_badge" name="hero_badge" type="text" value="{{ old('hero_badge', $landing->hero_badge) }}" required maxlength="255" class="{{ $inputClass }}">
                            @error('hero_badge')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="hero_cta_label" class="{{ $labelClass }}">Teks Tombol Utama</label>
                            <input id="hero_cta_label" name="hero_cta_label" type="text" value="{{ old('hero_cta_label', $landing->hero_cta_label) }}" required maxlength="100" class="{{ $inputClass }}">
                            @error('hero_cta_label')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="hero_title" class="{{ $labelClass }}">Judul Hero</label>
                            <input id="hero_title" name="hero_title" type="text" value="{{ old('hero_title', $landing->hero_title) }}" required maxlength="255" class="{{ $inputClass }}">
                            @error('hero_title')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="hero_highlight" class="{{ $labelClass }}">Teks Highlight</label>
                            <input id="hero_highlight" name="hero_highlight" type="text" value="{{ old('hero_highlight', $landing->hero_highlight) }}" required maxlength="255" class="{{ $inputClass }}">
                            <p class="{{ $hintClass }}">Ditampilkan menyambung setelah Judul Hero dengan warna sorotan.</p>
                            @error('hero_highlight')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div>
                        <label for="hero_lead" class="{{ $labelClass }}">Deskripsi Hero</label>
                        <textarea id="hero_lead" name="hero_lead" rows="3" required maxlength="2000" class="{{ $inputClass }}">{{ old('hero_lead', $landing->hero_lead) }}</textarea>
                        @error('hero_lead')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- Kontak & Footer --}}
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-base font-semibold text-slate-900">3. Kontak &amp; Footer</h2>
                    <p class="mt-1 text-sm text-slate-500">Dipakai di topbar, bagian Hubungi Kami, dan footer.</p>
                </div>
                <div class="space-y-4 px-5 py-5 sm:px-6">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="contact_email" class="{{ $labelClass }}">Email Kontak</label>
                            <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $landing->contact_email) }}" required maxlength="150" class="{{ $inputClass }}">
                            @error('contact_email')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="contact_phone" class="{{ $labelClass }}">Telepon / WhatsApp</label>
                            <input id="contact_phone" name="contact_phone" type="text" value="{{ old('contact_phone', $landing->contact_phone) }}" required maxlength="50" placeholder="Contoh: +62 21 5550 1234" class="{{ $inputClass }}">
                            @error('contact_phone')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="contact_address" class="{{ $labelClass }}">Alamat Pabrik</label>
                            <input id="contact_address" name="contact_address" type="text" value="{{ old('contact_address', $landing->contact_address) }}" required maxlength="500" class="{{ $inputClass }}">
                            @error('contact_address')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="contact_hours" class="{{ $labelClass }}">Jam Operasional</label>
                            <input id="contact_hours" name="contact_hours" type="text" value="{{ old('contact_hours', $landing->contact_hours) }}" required maxlength="150" class="{{ $inputClass }}">
                            @error('contact_hours')
                                <p class="{{ $errorClass }}">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <div>
                        <label for="footer_description" class="{{ $labelClass }}">Deskripsi Footer</label>
                        <textarea id="footer_description" name="footer_description" rows="2" required maxlength="1000" class="{{ $inputClass }}">{{ old('footer_description', $landing->footer_description) }}</textarea>
                        @error('footer_description')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <p class="text-xs text-slate-500">Pastikan teks sudah sesuai sebelum disimpan. Perubahan dapat diubah kembali kapan saja.</p>
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 sm:w-auto sm:py-2.5" data-loading-text="Menyimpan...">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                    <path d="M17 21v-8H7v8M7 3v5h8" />
                </svg>
                <span data-button-label>Simpan Perubahan</span>
            </button>
        </div>
    </form>
@endsection
