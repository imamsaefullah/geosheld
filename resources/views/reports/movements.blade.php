@extends('layouts.app')

@section('title', 'Laporan Mutasi Stok')

@section('content')
    @php
        use App\Support\NumberInput;
        use Illuminate\Support\Carbon;

        $filters = $report['filters'];
        $summary = $report['summary'];
        $hasFilter = $filters['q'] !== ''
            || $filters['item_id'] !== ''
            || $filters['type'] !== ''
            || $filters['source'] !== ''
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-sky-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Laporan
            </a>
            <span class="mt-3 block text-xs font-semibold uppercase tracking-widest text-sky-600">Laporan Persediaan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Laporan Mutasi Stok</h1>
            <p class="mt-1.5 max-w-3xl text-sm text-slate-500">Rincian seluruh transaksi barang masuk dan keluar yang masih aktif (belum dibatalkan), lengkap dengan sumber mutasi, customer, dan nomor referensi.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.movements.export', array_filter($filters)) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                </svg>
                Export CSV
            </a>
            @if (auth()->user()->canAccessFeature('items.view'))
                <a href="{{ route('reports.stock') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                    Laporan Stok
                </a>
            @endif
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Mutasi</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">{{ number_format($summary['count'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['in_count'], 0, ',', '.') }} masuk &middot; {{ number_format($summary['out_count'], 0, ',', '.') }} keluar</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Barang Masuk</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-800">+{{ NumberInput::format($summary['in_qty'], 0) }}</p>
            <p class="mt-0.5 text-xs text-emerald-700">Total unit masuk</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-rose-600">Barang Keluar</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-rose-800">−{{ NumberInput::format($summary['out_qty'], 0) }}</p>
            <p class="mt-0.5 text-xs text-rose-700">Total unit keluar</p>
        </div>
        <div class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">Selisih Mutasi</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums {{ $summary['net_qty'] < 0 ? 'text-rose-700' : 'text-sky-900' }}">{{ NumberInput::format($summary['net_qty'], 0) }}</p>
            <p class="mt-0.5 text-xs text-sky-700">Masuk dikurangi keluar</p>
        </div>
    </div>

    {{-- Filter --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('reports.movements') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12" role="search">
            <div class="lg:col-span-3">
                <label for="movement-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari</label>
                <input id="movement-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Referensi, catatan, barang, customer..." class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>
            <div class="lg:col-span-3">
                <label for="movement-item" class="mb-1.5 block text-xs font-medium text-slate-600">Barang</label>
                <select id="movement-item" name="item_id" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    <option value="">Semua Barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected($filters['item_id'] === (string) $item->id)>{{ $item->sku }} — {{ $item->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="movement-type" class="mb-1.5 block text-xs font-medium text-slate-600">Jenis Mutasi</label>
                <select id="movement-type" name="type" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    <option value="">Semua Jenis</option>
                    <option value="in" @selected($filters['type'] === 'in')>Masuk</option>
                    <option value="out" @selected($filters['type'] === 'out')>Keluar</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="movement-source" class="mb-1.5 block text-xs font-medium text-slate-600">Sumber</label>
                <select id="movement-source" name="source" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    <option value="">Semua Sumber</option>
                    <option value="manual" @selected($filters['source'] === 'manual')>Manual</option>
                    <option value="production" @selected($filters['source'] === 'production')>Produksi</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="movement-date-from" class="mb-1.5 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="movement-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label for="movement-date-to" class="mb-1.5 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="movement-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 sm:col-span-2 lg:col-span-12">
                <p class="text-xs text-slate-500">Mutasi yang sudah dibatalkan tidak dihitung dalam laporan ini.</p>
                <div class="flex items-center gap-3">
                    @if ($hasFilter)
                        <a href="{{ route('reports.movements') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-800">Reset filter</a>
                    @endif
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Terapkan</button>
                </div>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Rincian Mutasi Stok</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $report['movements']->total() }} mutasi ditemukan. Urutan terbaru di atas.</p>
            </div>
            @if ($filters['date_from'] !== '' || $filters['date_to'] !== '')
                <span class="inline-flex w-fit items-center rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold tabular-nums text-sky-700">
                    {{ $filters['date_from'] !== '' ? Carbon::parse($filters['date_from'])->format('d/m/Y') : '…' }}
                    &ndash;
                    {{ $filters['date_to'] !== '' ? Carbon::parse($filters['date_to'])->format('d/m/Y') : '…' }}
                </span>
            @endif
        </div>

        {{-- Kartu mutasi: mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($report['movements'] as $movement)
                @php
                    $item = $movement->item;
                    $isIn = $movement->isIn();
                @endphp
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono text-[11px] text-slate-400">{{ $item?->sku ?? '—' }}</p>
                            <p class="mt-0.5 text-sm font-semibold text-slate-900">{{ $item?->name ?? 'Barang terhapus' }}</p>
                            <p class="mt-0.5 text-xs tabular-nums text-slate-500">{{ $movement->moved_at?->format('d/m/Y H:i') }}</p>
                        </div>
                        <p class="flex-shrink-0 text-right text-base font-semibold tabular-nums {{ $isIn ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $isIn ? '+' : '−' }} {{ NumberInput::format($movement->quantity, 0) }} <span class="text-xs font-normal text-slate-500">{{ $item?->unit }}</span>
                        </p>
                    </div>
                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isIn ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $isIn ? 'Masuk' : 'Keluar' }}</span>
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $movement->isProduction() ? 'bg-violet-50 text-violet-700' : 'bg-slate-100 text-slate-600' }}">{{ $movement->isProduction() ? 'Produksi' : 'Manual' }}</span>
                        @if ($movement->reference_no)
                            <span class="font-mono text-[11px] text-slate-500">{{ $movement->reference_no }}</span>
                        @endif
                    </div>
                    @if ($movement->customer || $movement->note)
                        <p class="mt-2 text-xs text-slate-500">
                            @if ($movement->customer)Customer: <span class="font-semibold text-slate-700">{{ $movement->customer->name }}</span>@endif
                            @if ($movement->customer && $movement->note) &middot; @endif
                            @if ($movement->note){{ $movement->note }}@endif
                        </p>
                    @endif
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Tidak ada mutasi{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                    @if ($hasFilter)
                        <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.movements') }}" class="font-semibold text-sky-700">reset filter</a>.</p>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Tabel mutasi: desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Tanggal</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Barang</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Jenis / Sumber</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Masuk</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Keluar</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Customer / Referensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($report['movements'] as $movement)
                        @php
                            $item = $movement->item;
                            $isIn = $movement->isIn();
                        @endphp
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-xs text-slate-600 sm:px-6">{{ $movement->moved_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-mono text-[11px] text-slate-400">{{ $item?->sku ?? '—' }}</p>
                                <p class="mt-0.5 font-medium text-slate-900">{{ $item?->name ?? 'Barang terhapus' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isIn ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $isIn ? 'Masuk' : 'Keluar' }}</span>
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $movement->isProduction() ? 'bg-violet-50 text-violet-700' : 'bg-slate-100 text-slate-600' }}">{{ $movement->isProduction() ? 'Produksi' : 'Manual' }}</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $isIn ? 'text-emerald-700' : 'text-slate-300' }}">{{ $isIn ? '+'.NumberInput::format($movement->quantity, 0).' '.$item?->unit : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $isIn ? 'text-slate-300' : 'text-rose-700' }}">{{ $isIn ? '—' : '−'.NumberInput::format($movement->quantity, 0).' '.$item?->unit }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                @if ($movement->customer)
                                    <p class="font-medium text-slate-800">{{ $movement->customer->name }}</p>
                                @endif
                                @if ($movement->reference_no)
                                    <p class="font-mono text-[11px] text-slate-500 {{ $movement->customer ? 'mt-0.5' : '' }}">{{ $movement->reference_no }}</p>
                                @endif
                                @if ($movement->note)
                                    <p class="mt-0.5 max-w-xs whitespace-pre-line text-[11px] text-slate-400">{{ $movement->note }}</p>
                                @endif
                                @if (! $movement->customer && ! $movement->reference_no && ! $movement->note)
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Tidak ada mutasi{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                                @if ($hasFilter)
                                    <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.movements') }}" class="font-semibold text-sky-700">reset filter</a>.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($report['movements']->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $report['movements']->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-slate-400">Laporan ini hanya membaca riwayat mutasi aktif dan tidak mengubah stok barang.</p>
@endsection
