@extends('layouts.app')

@section('title', 'Laporan Stok Barang')

@section('content')
    @php
        use App\Support\NumberInput;
        use Illuminate\Support\Carbon;

        $filters = $report['filters'];
        $summary = $report['summary'];
        $hasFilter = $filters['q'] !== ''
            || $filters['status'] !== ''
            || $filters['sort'] !== 'name'
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
        $hasPeriod = $includeMovements && ($filters['date_from'] !== '' || $filters['date_to'] !== '');
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-emerald-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Laporan
            </a>
            <span class="mt-3 block text-xs font-semibold uppercase tracking-widest text-emerald-600">Laporan Persediaan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Laporan Stok Barang</h1>
            <p class="mt-1.5 max-w-3xl text-sm text-slate-500">Daftar stok seluruh barang aktif beserta batas minimum dan status ketersediaannya{{ $includeMovements ? '. Total barang masuk dan keluar dihitung dari mutasi aktif pada periode yang dipilih' : '' }}.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.stock.export', array_filter($filters)) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                </svg>
                Export CSV
            </a>
            @if ($includeMovements)
                <a href="{{ route('reports.movements') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                    Laporan Mutasi Stok
                </a>
            @endif
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total SKU</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">{{ number_format($summary['total_items'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Barang sesuai filter</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Total Unit Stok</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-800">{{ NumberInput::format($summary['total_stock'], 0) }}</p>
            <p class="mt-0.5 text-xs text-emerald-700">Akumulasi stok saat ini</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Stok Menipis</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-amber-900">{{ number_format($summary['low_stock'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-amber-700">Stok &gt; 0 dan &le; batas minimum</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-rose-600">Stok Habis</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-rose-900">{{ number_format($summary['out_of_stock'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-rose-700">Stok 0 atau negatif</p>
        </div>
    </div>

    @if ($includeMovements)
        <div class="mb-5 flex flex-col gap-2 rounded-2xl border border-sky-200 bg-sky-50/70 px-4 py-3.5 text-xs text-sky-900 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
            <p class="font-semibold uppercase tracking-wider text-sky-700">
                Mutasi {{ $hasPeriod ? 'periode terpilih' : 'sepanjang waktu' }}
                @if ($hasPeriod)
                    <span class="font-normal normal-case text-sky-700">
                        ({{ $filters['date_from'] !== '' ? Carbon::parse($filters['date_from'])->format('d/m/Y') : '…' }} &ndash; {{ $filters['date_to'] !== '' ? Carbon::parse($filters['date_to'])->format('d/m/Y') : '…' }})
                    </span>
                @endif
            </p>
            <p class="tabular-nums text-sky-900">
                Masuk <span class="font-semibold text-emerald-700">+{{ NumberInput::format($summary['in_qty'], 0) }}</span> unit
                &middot; Keluar <span class="font-semibold text-rose-700">−{{ NumberInput::format($summary['out_qty'], 0) }}</span> unit
                &middot; Selisih <span class="font-semibold">{{ NumberInput::format($summary['net_qty'], 0) }}</span> unit
            </p>
        </div>
    @else
        <div class="mb-5 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-500">
            Kolom total barang masuk dan keluar tidak ditampilkan karena akun Anda tidak memiliki akses fitur Riwayat Mutasi.
        </div>
    @endif

    {{-- Filter --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('reports.stock') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12" role="search">
            <div class="lg:col-span-3">
                <label for="stock-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari Barang</label>
                <input id="stock-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama barang atau SKU..." class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="stock-status" class="mb-1.5 block text-xs font-medium text-slate-600">Status Stok</label>
                <select id="stock-status" name="status" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Status</option>
                    <option value="safe" @selected($filters['status'] === 'safe')>Aman</option>
                    <option value="low" @selected($filters['status'] === 'low')>Menipis</option>
                    <option value="out" @selected($filters['status'] === 'out')>Habis</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="stock-sort" class="mb-1.5 block text-xs font-medium text-slate-600">Urutkan</label>
                <select id="stock-sort" name="sort" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="name" @selected($filters['sort'] === 'name')>Nama Barang (A–Z)</option>
                    <option value="stock_asc" @selected($filters['sort'] === 'stock_asc')>Stok Terkecil</option>
                    <option value="stock_desc" @selected($filters['sort'] === 'stock_desc')>Stok Terbesar</option>
                </select>
            </div>
            @if ($includeMovements)
                <div class="lg:col-span-2">
                    <label for="stock-date-from" class="mb-1.5 block text-xs font-medium text-slate-600">Mutasi Dari Tanggal</label>
                    <input id="stock-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                </div>
                <div class="lg:col-span-3">
                    <label for="stock-date-to" class="mb-1.5 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                    <input id="stock-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                </div>
            @endif
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 sm:col-span-2 lg:col-span-12">
                <p class="text-xs text-slate-500">Filter tanggal hanya memengaruhi perhitungan mutasi masuk/keluar, bukan stok saat ini.</p>
                <div class="flex items-center gap-3">
                    @if ($hasFilter)
                        <a href="{{ route('reports.stock') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Reset filter</a>
                    @endif
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Terapkan</button>
                </div>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Stok Barang</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $report['items']->total() }} barang ditemukan. Klik export CSV untuk mengunduh data sesuai filter aktif.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Aman</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-1 text-amber-700"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Menipis</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-rose-700"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>Habis</span>
            </div>
        </div>

        {{-- Kartu barang: mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($report['items'] as $row)
                @php $item = $row['item']; @endphp
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-[11px] text-slate-400">{{ $item->sku }}</p>
                            <p class="mt-0.5 text-sm font-semibold text-slate-900">{{ $item->name }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">Satuan: {{ $item->unit }}</p>
                        </div>
                        <span class="inline-flex flex-shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $row['status_class'] }}">{{ $row['status_label'] }}</span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Stok Saat Ini</p>
                            <p class="mt-0.5 text-base font-semibold tabular-nums text-slate-900">{{ NumberInput::format($item->current_stock, 0) }} <span class="text-xs font-normal text-slate-500">{{ $item->unit }}</span></p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Stok Minimum</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-slate-700">{{ NumberInput::format($item->min_stock, 0) }} <span class="font-normal text-slate-500">{{ $item->unit }}</span></p>
                        </div>
                        @if ($includeMovements)
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Masuk {{ $hasPeriod ? 'Periode' : '' }}</p>
                                <p class="mt-0.5 font-semibold tabular-nums text-emerald-700">+{{ NumberInput::format($row['in_qty'], 0) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Keluar {{ $hasPeriod ? 'Periode' : '' }}</p>
                                <p class="mt-0.5 font-semibold tabular-nums text-rose-700">−{{ NumberInput::format($row['out_qty'], 0) }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Tidak ada barang{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                    @if ($hasFilter)
                        <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.stock') }}" class="font-semibold text-emerald-700">reset filter</a>.</p>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Tabel barang: desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">SKU / Nama Barang</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Satuan</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Stok Saat Ini</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Stok Minimum</th>
                        @if ($includeMovements)
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Masuk</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Keluar</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Selisih</th>
                        @endif
                        <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($report['items'] as $row)
                        @php $item = $row['item']; @endphp
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-mono text-[11px] text-slate-400">{{ $item->sku }}</p>
                                <p class="mt-0.5 font-medium text-slate-900">{{ $item->name }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600 sm:px-6">{{ $item->unit }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">{{ NumberInput::format($item->current_stock, 0) }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-600 sm:px-6">{{ NumberInput::format($item->min_stock, 0) }}</td>
                            @if ($includeMovements)
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-emerald-700 sm:px-6">+{{ NumberInput::format($row['in_qty'], 0) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-rose-700 sm:px-6">−{{ NumberInput::format($row['out_qty'], 0) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums {{ $row['net_qty'] < 0 ? 'text-rose-700' : 'text-slate-800' }} sm:px-6">{{ NumberInput::format($row['net_qty'], 0) }}</td>
                            @endif
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $row['status_class'] }}">{{ $row['status_label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $includeMovements ? 8 : 5 }}" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Tidak ada barang{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                                @if ($hasFilter)
                                    <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.stock') }}" class="font-semibold text-emerald-700">reset filter</a>.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($report['items']->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $report['items']->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-slate-400">Laporan ini hanya membaca data master barang dan mutasi stok aktif; tidak ada stok yang diubah saat laporan dibuka atau diekspor.</p>
@endsection
