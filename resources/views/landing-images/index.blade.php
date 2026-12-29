@extends('layouts.app')

@section('title', 'Kelola Gambar Landing Page')

@section('content')
    @php
        $inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15';
        $fileClass = 'block w-full cursor-pointer rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200';
        $labelClass = 'mb-1.5 block text-sm font-medium text-slate-800';
        $hintClass = 'mt-1.5 text-xs text-slate-500';
        $errorClass = 'mt-1.5 text-xs font-medium text-rose-600';
        $primaryButtonClass = 'inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700';
        $isDefaultProduct = $slug === \App\Support\LandingCatalog::DEFAULT_SLUG;
        $publicUrl = $isDefaultProduct ? route('home') : route('landing.product', ['slug' => $slug]);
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
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Kelola Gambar Landing Page</h1>
            <p class="mt-1.5 max-w-2xl text-sm text-slate-500">Ganti gambar hero, gambar bagian tentang, dan atur galeri lapangan untuk halaman <span class="font-semibold text-slate-700">{{ $product['label'] }}</span>. Setiap halaman produk memiliki gambar sendiri. Format JPG, JPEG, PNG, atau WEBP maksimal 2 MB per gambar.</p>
        </div>
        <div class="flex flex-shrink-0 flex-wrap items-center gap-2.5">
            <span class="inline-flex h-10 items-center gap-2 rounded-full bg-slate-100 px-3.5 text-xs font-semibold tabular-nums text-slate-600">
                {{ number_format($gallery->count(), 0, ',', '.') }} gambar galeri
            </span>
            <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="inline-flex h-10 flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 3h7v7M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5" />
                </svg>
                Lihat Landing Page
            </a>
        </div>
    </div>

    @include('landing-partials.admin-tabs', ['productMenu' => $productMenu, 'mode' => 'images'])

    @if ($errors->any())
        <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            <p class="font-semibold">Perubahan gambar belum tersimpan.</p>
            <ul class="mt-1.5 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="space-y-5">
        {{-- Hero --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-semibold text-slate-900">1. Gambar Hero</h2>
                <p class="mt-1 text-sm text-slate-500">Latar belakang bagian paling atas halaman dan gambar pratinjau saat tautan landing page dibagikan.</p>
            </div>
            <div class="grid gap-5 px-5 py-5 sm:px-6 md:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] md:items-center">
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100">
                    <img src="{{ asset($hero->path) }}" alt="Pratinjau gambar hero" class="aspect-[16/9] w-full object-cover">
                </div>
                <form method="POST" action="{{ \App\Support\LandingCatalog::adminUrl('landing-images.update', $slug, ['landingImage' => $hero]) }}" enctype="multipart/form-data" data-submit-guard class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="hero-image" class="{{ $labelClass }}">Ganti Gambar Hero</label>
                        <input id="hero-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required class="{{ $fileClass }}">
                        <p class="{{ $hintClass }}">Rasio yang disarankan 16:9. File saat ini: <span class="font-medium text-slate-600">{{ $hero->filename() }}</span></p>
                        @error('image')
                            <p class="{{ $errorClass }}">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="{{ $primaryButtonClass }}" data-loading-text="Mengunggah...">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 16V4M8 8l4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" />
                        </svg>
                        <span data-button-label>Simpan Gambar Hero</span>
                    </button>
                </form>
            </div>
        </section>

        {{-- Tentang --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 class="text-base font-semibold text-slate-900">2. Gambar Bagian Tentang</h2>
                <p class="mt-1 text-sm text-slate-500">Dua gambar yang tampil di bagian "Tentang" halaman landing. Anda dapat mengganti gambar dan mengubah teks deskripsinya (alt).</p>
            </div>
            <div class="grid gap-5 px-5 py-5 sm:px-6 lg:grid-cols-2">
                @foreach ([
                    ['label' => 'Gambar Utama', 'image' => $aboutMain, 'id' => 'about-main'],
                    ['label' => 'Gambar Sekunder', 'image' => $aboutSecondary, 'id' => 'about-secondary'],
                ] as $about)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
                            <img src="{{ asset($about['image']->path) }}" alt="Pratinjau {{ strtolower($about['label']) }}" class="aspect-[4/3] w-full object-cover">
                        </div>
                        <form method="POST" action="{{ \App\Support\LandingCatalog::adminUrl('landing-images.update', $slug, ['landingImage' => $about['image']]) }}" enctype="multipart/form-data" data-submit-guard class="mt-4 space-y-3.5">
                            @csrf
                            @method('PUT')
                            <div>
                                <label for="{{ $about['id'] }}-alt" class="{{ $labelClass }}">Deskripsi Gambar (alt)</label>
                                <input id="{{ $about['id'] }}-alt" name="alt" type="text" value="{{ old('alt', $about['image']->alt) }}" maxlength="255" class="{{ $inputClass }}">
                                <p class="{{ $hintClass }}">Teks alternatif untuk aksesibilitas dan mesin pencari.</p>
                            </div>
                            <div>
                                <label for="{{ $about['id'] }}-image" class="{{ $labelClass }}">Ganti Gambar <span class="font-normal text-slate-400">(opsional)</span></label>
                                <input id="{{ $about['id'] }}-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="{{ $fileClass }}">
                                <p class="{{ $hintClass }}">File saat ini: <span class="font-medium text-slate-600">{{ $about['image']->filename() }}</span></p>
                            </div>
                            <button type="submit" class="{{ $primaryButtonClass }}" data-loading-text="Menyimpan...">
                                <span data-button-label>Simpan {{ $about['label'] }}</span>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Galeri --}}
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:px-6">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">3. Galeri Lapangan</h2>
                    <p class="mt-1 text-sm text-slate-500">Tambah, ubah, urutkan, atau hapus gambar galeri. Urutan di halaman mengikuti urutan daftar di bawah.</p>
                </div>
                <button
                    type="button"
                    data-open-gallery-create
                    class="inline-flex h-10 flex-shrink-0 items-center justify-center gap-2 rounded-full bg-sky-600 px-4 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Tambah Gambar
                </button>
            </div>

            @if ($gallery->isEmpty())
                <div class="px-6 py-12 text-center">
                    <p class="text-sm font-medium text-slate-700">Belum ada gambar galeri.</p>
                    <p class="mt-1 text-xs text-slate-500">Tambahkan gambar untuk menampilkannya di bagian Galeri Lapangan.</p>
                    <button
                        type="button"
                        data-open-gallery-create
                        class="mt-4 inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700"
                    >
                        Tambah Gambar
                    </button>
                </div>
            @else
                <div class="grid gap-4 px-5 py-5 sm:grid-cols-2 sm:px-6 xl:grid-cols-3">
                    @foreach ($gallery as $image)
                        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            <div class="relative aspect-[16/10] bg-slate-100">
                                <img src="{{ asset($image->path) }}" alt="{{ $image->alt }}" class="h-full w-full object-cover">
                                @if ($image->tag)
                                    <span class="absolute left-3 top-3 rounded-full bg-slate-900/75 px-2.5 py-1 text-[11px] font-semibold text-white backdrop-blur-sm">{{ $image->tag }}</span>
                                @endif
                                <span class="absolute right-3 top-3 inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-white/90 px-1.5 text-[11px] font-semibold tabular-nums text-slate-700 shadow-sm">{{ $loop->iteration }}</span>
                            </div>
                            <div class="p-4">
                                <h3 class="text-sm font-semibold leading-snug text-slate-900">{{ $image->title }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ $image->layoutLabel() }} &middot; {{ $image->filename() }}</p>
                                @if ($image->alt)
                                    <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-slate-500">{{ $image->alt }}</p>
                                @endif
                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        data-edit-gallery
                                        data-action="{{ \App\Support\LandingCatalog::adminUrl('landing-images.update', $slug, ['landingImage' => $image]) }}"
                                        data-title="{{ $image->title }}"
                                        data-tag="{{ $image->tag }}"
                                        data-alt="{{ $image->alt }}"
                                        data-layout="{{ $image->layout }}"
                                        data-filename="{{ $image->filename() }}"
                                        class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                                    >
                                        Ubah
                                    </button>
                                    <form method="POST" action="{{ \App\Support\LandingCatalog::adminUrl('landing-images.move', $slug, ['landingImage' => $image]) }}" data-submit-guard>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="direction" value="up">
                                        <button
                                            type="submit"
                                            @disabled($loop->first)
                                            title="Naikkan urutan"
                                            aria-label="Naikkan urutan {{ $image->title }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-600 transition hover:border-slate-400 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:border-slate-300 disabled:hover:bg-white"
                                            data-loading-text="Memproses..."
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m18 15-6-6-6 6" />
                                            </svg>
                                            <span class="sr-only" data-button-label>Naikkan urutan</span>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ \App\Support\LandingCatalog::adminUrl('landing-images.move', $slug, ['landingImage' => $image]) }}" data-submit-guard>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="direction" value="down">
                                        <button
                                            type="submit"
                                            @disabled($loop->last)
                                            title="Turunkan urutan"
                                            aria-label="Turunkan urutan {{ $image->title }}"
                                            class="inline-flex h-8 w-8 items-center justify-center rounded-xl border border-slate-300 bg-white text-slate-600 transition hover:border-slate-400 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-35 disabled:hover:border-slate-300 disabled:hover:bg-white"
                                            data-loading-text="Memproses..."
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="m6 9 6 6 6-6" />
                                            </svg>
                                            <span class="sr-only" data-button-label>Turunkan urutan</span>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ \App\Support\LandingCatalog::adminUrl('landing-images.destroy', $slug, ['landingImage' => $image]) }}" data-confirm="Hapus gambar galeri &quot;{{ $image->title }}&quot; dari landing page?" data-submit-guard class="ml-auto">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50"
                                            data-loading-text="Menghapus..."
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    {{-- Dialog tambah gambar galeri --}}
    <dialog id="create-gallery-dialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="create-gallery-title">
        <form method="POST" action="{{ \App\Support\LandingCatalog::adminUrl('landing-images.gallery.store', $slug) }}" enctype="multipart/form-data" data-submit-guard class="max-h-[90vh] overflow-y-auto p-6">
            @csrf
            <h2 id="create-gallery-title" class="text-base font-semibold text-slate-900">Tambah Gambar Galeri</h2>
            <p class="mt-1 text-sm text-slate-500">Unggah gambar baru untuk ditampilkan di bagian Galeri Lapangan.</p>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="create-gallery-image" class="{{ $labelClass }}">File Gambar</label>
                    <input id="create-gallery-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required class="{{ $fileClass }}">
                    <p class="{{ $hintClass }}">Format JPG, JPEG, PNG, atau WEBP, maksimal 2 MB.</p>
                </div>
                <div>
                    <label for="create-gallery-title-input" class="{{ $labelClass }}">Judul Gambar</label>
                    <input id="create-gallery-title-input" name="title" type="text" value="{{ old('title') }}" required maxlength="255" placeholder="Contoh: Pemasangan pada badan jalan" class="{{ $inputClass }}">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="create-gallery-tag" class="{{ $labelClass }}">Tag <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="create-gallery-tag" name="tag" type="text" value="{{ old('tag') }}" maxlength="100" placeholder="Contoh: Aplikasi lapangan" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="create-gallery-layout" class="{{ $labelClass }}">Tata Letak</label>
                        <select id="create-gallery-layout" name="layout" class="{{ $inputClass }}">
                            @foreach ($layouts as $value => $label)
                                <option value="{{ $value }}" @selected(old('layout', '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="create-gallery-alt" class="{{ $labelClass }}">Deskripsi Gambar (alt) <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="create-gallery-alt" name="alt" type="text" value="{{ old('alt') }}" maxlength="255" placeholder="Deskripsi singkat isi gambar untuk aksesibilitas" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-close-dialog class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700" data-loading-text="Mengunggah...">Simpan Gambar</button>
            </div>
        </form>
    </dialog>

    {{-- Dialog ubah gambar galeri --}}
    <dialog id="edit-gallery-dialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="edit-gallery-title">
        <form id="edit-gallery-form" method="POST" action="" enctype="multipart/form-data" data-submit-guard class="max-h-[90vh] overflow-y-auto p-6">
            @csrf
            @method('PUT')
            <h2 id="edit-gallery-title" class="text-base font-semibold text-slate-900">Ubah Gambar Galeri</h2>
            <p class="mt-1 text-sm text-slate-500">Perbarui keterangan atau ganti file gambar. File saat ini: <span class="font-medium text-slate-600" data-edit-gallery-filename></span></p>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="edit-gallery-image" class="{{ $labelClass }}">Ganti File Gambar <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="edit-gallery-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="{{ $fileClass }}">
                    <p class="{{ $hintClass }}">Biarkan kosong bila hanya ingin mengubah keterangan gambar.</p>
                </div>
                <div>
                    <label for="edit-gallery-title-input" class="{{ $labelClass }}">Judul Gambar</label>
                    <input id="edit-gallery-title-input" name="title" type="text" required maxlength="255" class="{{ $inputClass }}">
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit-gallery-tag" class="{{ $labelClass }}">Tag <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="edit-gallery-tag" name="tag" type="text" maxlength="100" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="edit-gallery-layout" class="{{ $labelClass }}">Tata Letak</label>
                        <select id="edit-gallery-layout" name="layout" class="{{ $inputClass }}">
                            @foreach ($layouts as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="edit-gallery-alt" class="{{ $labelClass }}">Deskripsi Gambar (alt) <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="edit-gallery-alt" name="alt" type="text" maxlength="255" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-close-dialog class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700" data-loading-text="Menyimpan...">Simpan Perubahan</button>
            </div>
        </form>
    </dialog>

    <script>
        (function () {
            function wireDialog(dialog) {
                if (!dialog) {
                    return;
                }

                dialog.addEventListener('click', function (event) {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });

                dialog.querySelectorAll('[data-close-dialog]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        dialog.close();
                    });
                });
            }

            const createDialog = document.getElementById('create-gallery-dialog');
            const editDialog = document.getElementById('edit-gallery-dialog');
            const editForm = document.getElementById('edit-gallery-form');

            wireDialog(createDialog);
            wireDialog(editDialog);

            document.querySelectorAll('[data-open-gallery-create]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (createDialog) {
                        createDialog.showModal();
                    }
                });
            });

            document.querySelectorAll('[data-edit-gallery]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (!editForm || !editDialog) {
                        return;
                    }

                    editForm.action = button.dataset.action || '';
                    editForm.querySelector('[name="title"]').value = button.dataset.title || '';
                    editForm.querySelector('[name="tag"]').value = button.dataset.tag || '';
                    editForm.querySelector('[name="alt"]').value = button.dataset.alt || '';
                    editForm.querySelector('[name="layout"]').value = button.dataset.layout || '';
                    editForm.querySelector('[name="image"]').value = '';

                    const filename = editDialog.querySelector('[data-edit-gallery-filename]');

                    if (filename) {
                        filename.textContent = button.dataset.filename || '';
                    }

                    editDialog.showModal();
                });
            });
        })();
    </script>
@endsection
