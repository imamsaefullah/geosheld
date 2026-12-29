@extends('layouts.app')

@section('title', 'Kelola Landing Page')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Superadmin</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Kelola Landing Page</h1>
            <p class="mt-1.5 max-w-2xl text-sm text-slate-500">Pilih halaman produk untuk mengatur teks dan fotonya. Setiap halaman produk memiliki konten, gambar hero, gambar tentang, dan galeri sendiri.</p>
        </div>
        <span class="inline-flex h-10 flex-shrink-0 items-center gap-2 rounded-full bg-slate-100 px-3.5 text-xs font-semibold tabular-nums text-slate-600">
            {{ $totalProducts }} halaman produk
        </span>
    </div>

    <div class="grid gap-5 lg:grid-cols-2 xl:grid-cols-3">
        @foreach ($cards as $card)
            <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="relative aspect-[16/9] bg-slate-100">
                    <img src="{{ asset($card['hero_image']) }}" alt="Pratinjau hero {{ $card['label'] }}" class="h-full w-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/80 via-slate-900/20 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-4">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-semibold text-slate-700 backdrop-blur-sm">
                            <span class="h-2 w-2 rounded-full" style="background-color: {{ $card['theme_color'] }};"></span>
                            {{ $card['label'] }}
                        </span>
                        <p class="mt-2 line-clamp-2 text-sm font-semibold leading-snug text-white">{{ $card['tagline'] }}</p>
                    </div>
                </div>

                <div class="flex flex-1 flex-col p-5">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span @class([
                            'inline-flex items-center rounded-full px-2.5 py-1 font-semibold',
                            'bg-emerald-50 text-emerald-700' => $card['customized'],
                            'bg-slate-100 text-slate-600' => ! $card['customized'],
                        ])>
                            {{ $card['customized'] ? 'Teks sudah diatur' : 'Teks bawaan' }}
                        </span>
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 font-semibold tabular-nums text-slate-600">
                            {{ $card['gallery_count'] }} gambar galeri
                        </span>
                    </div>

                    <p class="mt-3 truncate text-xs text-slate-500" title="{{ $card['contact_email'] }}">{{ $card['contact_email'] }}</p>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <a href="{{ $card['images_url'] }}" class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2" />
                                <circle cx="8.5" cy="8.5" r="1.5" />
                                <path d="m21 15-5-5L5 21" />
                            </svg>
                            Kelola Gambar
                        </a>
                        <a href="{{ $card['settings_url'] }}" class="inline-flex flex-1 items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                            Atur Teks
                        </a>
                    </div>
                    <a href="{{ $card['public_url'] }}" target="_blank" rel="noopener" class="mt-3 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-sky-700 transition hover:text-sky-800">
                        Lihat halaman produk
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 3h7v7M10 14 21 3M21 14v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5" />
                        </svg>
                    </a>
                </div>
            </article>
        @endforeach
    </div>
@endsection
