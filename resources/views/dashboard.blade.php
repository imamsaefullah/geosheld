@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Ringkasan Stok</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Dashboard</h1>
            <p class="mt-1.5 text-sm text-slate-500">Pantau stok barang, stok menipis, dan catat mutasi masuk/keluar dengan cepat.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (auth()->user()->canAccessFeature('productions.view'))
                <a href="{{ route('productions.index') }}" class="inline-flex items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                    Produksi
                </a>
            @endif
            @if (auth()->user()->canAccessFeature('movements.view'))
                <a href="{{ route('movements.index') }}" class="inline-flex items-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                    Riwayat Mutasi
                </a>
            @endif
            @if (auth()->user()->canAccessFeature('items.manage'))
                <a href="{{ route('items.create') }}" class="inline-flex items-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Tambah Barang
                </a>
            @endif
        </div>
    </div>

    {{-- Kartu statistik --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-2 sm:items-center sm:gap-3">
                <p class="text-xs font-medium leading-snug text-slate-500 sm:text-sm">Total Barang</p>
                <span class="hidden h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                        <path d="m3 8 9 5 9-5M12 13v8" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:mt-3 sm:text-3xl">{{ number_format($stats['total_items'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] leading-snug text-slate-500 sm:text-xs">Jenis barang aktif terdaftar</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-2 sm:items-center sm:gap-3">
                <p class="text-xs font-medium leading-snug text-slate-500 sm:text-sm">Total Unit Stok</p>
                <span class="hidden h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 19V5m0 14h16M8 15l3-4 3 2 4-6" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:mt-3 sm:text-3xl">{{ number_format($stats['total_stock'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] leading-snug text-slate-500 sm:text-xs">Akumulasi seluruh barang</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-2 sm:items-center sm:gap-3">
                <p class="text-xs font-medium leading-snug text-slate-500 sm:text-sm">Stok Menipis</p>
                <span class="hidden h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 4 3 20h18L12 4Zm0 6v4m0 3h.01" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight tabular-nums sm:mt-3 sm:text-3xl {{ $stats['low_stock'] > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ number_format($stats['low_stock'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] leading-snug text-slate-500 sm:text-xs">Barang dengan stok &le; minimum</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-start justify-between gap-2 sm:items-center sm:gap-3">
                <p class="text-xs font-medium leading-snug text-slate-500 sm:text-sm">Mutasi Hari Ini</p>
                <span class="hidden h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M7 7h11l-3-3m3 3-3 3M17 17H6l3 3m-3-3 3-3" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:mt-3 sm:text-3xl">{{ number_format($stats['movements_today'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] leading-snug text-slate-500 sm:text-xs">Transaksi keluar-masuk hari ini</p>
        </div>
    </div>

    {{-- Form mutasi cepat + daftar stok menipis --}}
    <div class="mt-6 grid gap-6 xl:grid-cols-5">
        <div class="xl:col-span-3">
            @if (auth()->user()->canAccessFeature('movements.create'))
                @include('partials.movement-form', ['formItems' => $allItems])
            @else
                <div class="h-full rounded-2xl border border-dashed border-slate-300 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">Form Cepat Barang Masuk &amp; Keluar</h2>
                    <p class="mt-2 text-sm text-slate-500">Role admin Anda belum memiliki akses untuk mencatat mutasi stok. Hubungi superadmin untuk meminta akses fitur ini.</p>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 xl:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Stok Menipis</h2>
                    <p class="mt-1 text-sm text-slate-500">Barang yang perlu segera diisi ulang.</p>
                </div>
                @if ($lowStockItems->isNotEmpty())
                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                        {{ $lowStockItems->count() }} item
                    </span>
                @endif
            </div>

            @if ($lowStockItems->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                    <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m5 12 4 4 10-10" />
                        </svg>
                    </span>
                    <p class="mt-3 text-sm font-medium text-slate-700">Semua stok aman</p>
                    <p class="mt-1 text-xs text-slate-500">Tidak ada barang di bawah batas minimum.</p>
                </div>
            @else
                <ul class="mt-5 space-y-3">
                    @foreach ($lowStockItems as $lowStockItem)
                        <li class="flex items-center justify-between gap-3 rounded-xl border border-amber-100 bg-amber-50/60 px-3.5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $lowStockItem->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $lowStockItem->sku }} &middot; min. {{ number_format($lowStockItem->min_stock, 0, ',', '.') }} {{ $lowStockItem->unit }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-semibold text-amber-700 tabular-nums">{{ number_format($lowStockItem->current_stock, 0, ',', '.') }}</p>
                                <p class="text-[11px] text-amber-600">{{ $lowStockItem->unit }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- Tabel stok barang --}}
    @if (auth()->user()->canAccessFeature('items.view'))
    <div id="stok" class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Stok Barang</h2>
                <p class="mt-1 text-sm text-slate-500">Daftar stok terkini seluruh barang.</p>
            </div>
            <form method="GET" action="{{ route('dashboard') }}#stok" class="flex w-full gap-2 sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-3.5-3.5" />
                    </svg>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau SKU..." class="block w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Cari</button>
            </form>
        </div>

        {{-- Kartu stok: tampilan mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($items as $item)
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-xs font-medium text-slate-500">{{ $item->sku }}</p>
                            <p class="mt-0.5 text-sm font-semibold text-slate-900">{{ $item->name }}</p>
                        </div>
                        @if ($item->isLowStock())
                            <span class="inline-flex flex-shrink-0 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                Menipis
                            </span>
                        @else
                            <span class="inline-flex flex-shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Aman
                            </span>
                        @endif
                    </div>
                    <div class="mt-3 flex items-end justify-between gap-3">
                        <div class="flex gap-5">
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Stok saat ini</p>
                                <p class="mt-0.5 text-base font-semibold tabular-nums {{ $item->isLowStock() ? 'text-amber-600' : 'text-slate-900' }}">
                                    {{ number_format($item->current_stock, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-slate-500">{{ $item->unit }}</span>
                                </p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Stok min.</p>
                                <p class="mt-0.5 text-base font-semibold tabular-nums text-slate-600">{{ number_format($item->min_stock, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        @if (auth()->user()->canAccessFeature('items.manage'))
                            <a href="{{ route('items.edit', $item) }}" class="inline-flex flex-shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                        @else
                            <span class="text-xs text-slate-400">Lihat saja</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Belum ada barang{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($search !== '')
                            Coba kata kunci lain atau <a href="{{ route('dashboard') }}#stok" class="font-semibold text-sky-700">reset pencarian</a>.
                        @elseif (auth()->user()->canAccessFeature('items.manage'))
                            Mulai dengan <a href="{{ route('items.create') }}" class="font-semibold text-sky-700">menambahkan barang pertama</a>.
                        @else
                            Belum ada data barang yang dapat ditampilkan.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Tabel stok: tampilan desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">SKU</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Nama Barang</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Satuan</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Stok Saat Ini</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Stok Min.</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($items as $item)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-medium text-slate-500 sm:px-6">{{ $item->sku }}</td>
                            <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $item->name }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-500 sm:px-6">{{ $item->unit }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums {{ $item->isLowStock() ? 'text-amber-600' : 'text-slate-900' }} sm:px-6">{{ number_format($item->current_stock, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-500 sm:px-6">{{ number_format($item->min_stock, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                @if ($item->isLowStock())
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        Menipis
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Aman
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                @if (auth()->user()->canAccessFeature('items.manage'))
                                    <a href="{{ route('items.edit', $item) }}" class="font-semibold text-sky-700 transition hover:text-sky-800">Edit</a>
                                @else
                                    <span class="text-xs text-slate-400">Lihat saja</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada barang{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($search !== '')
                                        Coba kata kunci lain atau <a href="{{ route('dashboard') }}#stok" class="font-semibold text-sky-700">reset pencarian</a>.
                                    @elseif (auth()->user()->canAccessFeature('items.manage'))
                                        Mulai dengan <a href="{{ route('items.create') }}" class="font-semibold text-sky-700">menambahkan barang pertama</a>.
                                    @else
                                        Belum ada data barang yang dapat ditampilkan.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $items->links() }}
            </div>
        @endif
    </div>
    @endif

    {{-- Mutasi terbaru --}}
    @if (auth()->user()->canAccessFeature('movements.view'))
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 border-b border-slate-100 p-5 sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Mutasi Terbaru</h2>
                <p class="mt-1 text-sm text-slate-500">5 transaksi terakhir yang tercatat.</p>
            </div>
            <a href="{{ route('movements.index') }}" class="text-sm font-semibold text-sky-700 transition hover:text-sky-800">Lihat semua</a>
        </div>

        {{-- Kartu mutasi terbaru: tampilan mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($recentMovements as $movement)
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $movement->item?->name ?? 'Barang dihapus' }}</p>
                            <p class="mt-0.5 font-mono text-xs text-slate-400">{{ $movement->item?->sku }} &middot; {{ $movement->moved_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <p class="flex-shrink-0 whitespace-nowrap text-right text-sm font-semibold tabular-nums {{ $movement->isIn() ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $movement->isIn() ? '+' : '−' }}{{ number_format($movement->quantity, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        @if ($movement->isIn())
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Masuk</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Keluar</span>
                        @endif
                        @if ($movement->isProduction())
                            <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">Produksi</span>
                        @endif
                    </div>
                    @if ($movement->customer || $movement->reference_no)
                        <dl class="mt-3 space-y-1.5 text-xs">
                            @if ($movement->customer)
                                <div class="flex gap-2">
                                    <dt class="w-20 flex-shrink-0 text-slate-400">Customer</dt>
                                    <dd class="min-w-0 text-slate-600">{{ $movement->customer->name }}</dd>
                                </div>
                            @endif
                            @if ($movement->reference_no)
                                <div class="flex gap-2">
                                    <dt class="w-20 flex-shrink-0 text-slate-400">Referensi</dt>
                                    <dd class="min-w-0 break-words font-mono text-slate-600">{{ $movement->reference_no }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif
                </div>
            @empty
                <div class="px-5 py-10 text-center text-sm text-slate-500 sm:px-6">Belum ada mutasi stok.</div>
            @endforelse
        </div>

        {{-- Tabel mutasi terbaru: tampilan desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Waktu</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Barang</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Customer / PT</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Tipe</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Jumlah</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Referensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($recentMovements as $movement)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-500 sm:px-6">{{ $movement->moved_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $movement->item?->name ?? 'Barang dihapus' }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ $movement->item?->sku }}</p>
                            </td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $movement->customer?->name ?? '—' }}</p>
                                @if ($movement->customer?->npwp)
                                    <p class="font-mono text-xs tabular-nums text-slate-400">{{ $movement->customer->npwp }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($movement->isIn())
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Masuk</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Keluar</span>
                                    @endif
                                    @if ($movement->isProduction())
                                        <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">Produksi</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums {{ $movement->isIn() ? 'text-emerald-600' : 'text-rose-600' }} sm:px-6">
                                {{ $movement->isIn() ? '+' : '−' }}{{ number_format($movement->quantity, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-500 sm:px-6">{{ $movement->reference_no ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada mutasi stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endsection
