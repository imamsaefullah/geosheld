@extends('layouts.app')

@section('title', 'Laporan Buku Kas')

@section('content')
    @php
        use App\Support\NumberInput;
        use Illuminate\Support\Carbon;

        $filters = $report['filters'];
        $summary = $report['summary'];
        $entries = $report['entries'];
        $runningBalances = $report['runningBalances'];
        $types = $report['types'];
        $cashMethods = $report['cash_methods'];
        $hasFilter = $filters['q'] !== ''
            || $filters['type'] !== ''
            || $filters['method'] !== ''
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-teal-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Laporan
            </a>
            <span class="mt-3 block text-xs font-semibold uppercase tracking-widest text-teal-600">Laporan Keuangan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Laporan Buku Kas</h1>
            <p class="mt-1.5 max-w-3xl text-sm text-slate-500">Rekap kas masuk dan kas keluar operasional berdasarkan periode, jenis, dan metode pembayaran. Saldo berjalan dihitung dari seluruh transaksi sesuai tanggal dan urutan input.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.cash.export', array_filter($filters)) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                </svg>
                Export CSV
            </a>
            <a href="{{ route('cash-entries.index') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-teal-600/20 transition hover:bg-teal-700">
                Buka Buku Kas
            </a>
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Kas Masuk{{ $hasFilter ? ' (sesuai filter)' : '' }}</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-800">Rp {{ NumberInput::rupiah($summary['income']) }}</p>
            <p class="mt-0.5 text-xs text-emerald-700">Total penerimaan kas/bank</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-rose-600">Kas Keluar{{ $hasFilter ? ' (sesuai filter)' : '' }}</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-rose-800">Rp {{ NumberInput::rupiah($summary['expense']) }}</p>
            <p class="mt-0.5 text-xs text-rose-700">Total pengeluaran kas/bank</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Selisih{{ $hasFilter ? ' (sesuai filter)' : '' }}</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums {{ $summary['net'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">Rp {{ NumberInput::rupiah($summary['net']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['count'], 0, ',', '.') }} transaksi sesuai filter</p>
        </div>
        <div class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">Saldo Kas Saat Ini</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums {{ $summary['current_balance'] < 0 ? 'text-rose-700' : 'text-sky-900' }}">Rp {{ NumberInput::rupiah($summary['current_balance']) }}</p>
            @if ($filters['date_from'] !== '')
                <p class="mt-0.5 text-xs text-sky-700">Saldo sebelum {{ Carbon::parse($filters['date_from'])->format('d/m/Y') }}: Rp {{ NumberInput::rupiah($summary['opening_balance']) }}</p>
            @else
                <p class="mt-0.5 text-xs text-sky-700">Seluruh transaksi (tanpa filter)</p>
            @endif
        </div>
    </div>

    {{-- Rekap kategori & metode --}}
    @if ($report['categories'] !== [] || $report['methods'] !== [])
        <div class="mb-5 grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-sm font-semibold text-slate-900">Rekap per Kategori</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Total kas masuk, kas keluar, dan selisih tiap kategori sesuai filter.</p>
                </div>
                @if ($report['categories'] === [])
                    <p class="px-5 py-6 text-center text-sm text-slate-500 sm:px-6">Belum ada data kategori untuk filter ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-2.5 sm:px-6">Kategori</th>
                                    <th scope="col" class="px-5 py-2.5 text-right sm:px-6">Masuk</th>
                                    <th scope="col" class="px-5 py-2.5 text-right sm:px-6">Keluar</th>
                                    <th scope="col" class="px-5 py-2.5 text-right sm:px-6">Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($report['categories'] as $group)
                                    <tr class="align-top">
                                        <td class="px-5 py-3 sm:px-6">
                                            <p class="font-medium text-slate-800">{{ $group['label'] }}</p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ number_format($group['count'], 0, ',', '.') }} transaksi</p>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-emerald-700 sm:px-6">Rp {{ NumberInput::rupiah($group['income']) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-rose-700 sm:px-6">Rp {{ NumberInput::rupiah($group['expense']) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums sm:px-6 {{ $group['net'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">Rp {{ NumberInput::rupiah($group['net']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-sm font-semibold text-slate-900">Rekap per Metode</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Total kas masuk, kas keluar, dan selisih tiap metode pembayaran sesuai filter.</p>
                </div>
                @if ($report['methods'] === [])
                    <p class="px-5 py-6 text-center text-sm text-slate-500 sm:px-6">Belum ada data metode untuk filter ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-5 py-2.5 sm:px-6">Metode</th>
                                    <th scope="col" class="px-5 py-2.5 text-right sm:px-6">Masuk</th>
                                    <th scope="col" class="px-5 py-2.5 text-right sm:px-6">Keluar</th>
                                    <th scope="col" class="px-5 py-2.5 text-right sm:px-6">Selisih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($report['methods'] as $group)
                                    <tr class="align-top">
                                        <td class="px-5 py-3 sm:px-6">
                                            <p class="font-medium text-slate-800">{{ $group['label'] }}</p>
                                            <p class="mt-0.5 text-xs text-slate-400">{{ number_format($group['count'], 0, ',', '.') }} transaksi</p>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-emerald-700 sm:px-6">Rp {{ NumberInput::rupiah($group['income']) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-rose-700 sm:px-6">Rp {{ NumberInput::rupiah($group['expense']) }}</td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right font-semibold tabular-nums sm:px-6 {{ $group['net'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">Rp {{ NumberInput::rupiah($group['net']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Filter --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('reports.cash') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end" role="search">
            <div class="lg:col-span-3">
                <label for="report-cash-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari</label>
                <input id="report-cash-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="No. entri, keterangan, kategori, referensi..." class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="report-cash-type" class="mb-1.5 block text-xs font-medium text-slate-600">Jenis Kas</label>
                <select id="report-cash-type" name="type" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15">
                    <option value="">Semua Jenis</option>
                    @foreach ($types as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected($filters['type'] === $typeKey)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="report-cash-method" class="mb-1.5 block text-xs font-medium text-slate-600">Metode</label>
                <select id="report-cash-method" name="method" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15">
                    <option value="">Semua Metode</option>
                    @foreach ($cashMethods as $methodKey => $methodLabel)
                        <option value="{{ $methodKey }}" @selected($filters['method'] === $methodKey)>{{ $methodLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="report-cash-date-from" class="mb-1.5 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="report-cash-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="report-cash-date-to" class="mb-1.5 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="report-cash-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15">
            </div>
            <div class="flex items-center justify-end gap-2 lg:col-span-1">
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 lg:w-auto">Terapkan</button>
            </div>
            @if ($hasFilter)
                <div class="sm:col-span-2 lg:col-span-12">
                    <a href="{{ route('reports.cash') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">Reset semua filter</a>
                </div>
            @endif
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Rincian Buku Kas</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $entries->total() }} entri ditemukan. Saldo berjalan adalah saldo kas setelah transaksi tersebut diposting.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Masuk</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-rose-700"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>Keluar</span>
            </div>
        </div>

        {{-- Kartu entri: mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($entries as $entry)
                @php $runningBalance = $runningBalances[$entry->id] ?? 0.0; @endphp
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $entry->typeBadgeClass() }}">{{ $entry->typeLabel() }}</span>
                                @if ($entry->category)
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $entry->category }}</span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ $entry->description }}</p>
                            <p class="mt-1 break-all font-mono text-[11px] text-slate-500">{{ $entry->entry_no }}</p>
                        </div>
                        <p class="flex-shrink-0 text-right text-base font-semibold tabular-nums {{ $entry->isIn() ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $entry->isIn() ? '+' : '−' }} Rp {{ NumberInput::rupiah($entry->amount) }}
                        </p>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-500">
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Tanggal</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-slate-700">{{ $entry->entry_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Metode / Bank</p>
                            <p class="mt-0.5 font-semibold text-slate-700">{{ $entry->methodLabel() }}@if ($entry->bank_code) &middot; {{ $entry->bankLabel() }}@endif</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Saldo Berjalan</p>
                            <p class="mt-0.5 font-semibold tabular-nums {{ $runningBalance < 0 ? 'text-rose-700' : 'text-slate-800' }}">Rp {{ NumberInput::rupiah($runningBalance) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Referensi</p>
                            <p class="mt-0.5 break-all font-mono text-[11px] font-semibold text-slate-600">{{ $entry->reference_no ?: '—' }}</p>
                        </div>
                    </div>
                    @if ($entry->note)
                        <p class="mt-2 whitespace-pre-line rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $entry->note }}</p>
                    @endif
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Belum ada entri kas{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                    @if ($hasFilter)
                        <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.cash') }}" class="font-semibold text-teal-700">reset filter</a>.</p>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Tabel entri: desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Tanggal</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">No. Entri / Jenis</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Keterangan</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Metode / Bank</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Masuk</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Keluar</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Saldo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($entries as $entry)
                        @php $runningBalance = $runningBalances[$entry->id] ?? 0.0; @endphp
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $entry->entry_date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <span class="font-mono text-[11px] font-semibold text-slate-700">{{ $entry->entry_no }}</span>
                                <div class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $entry->typeBadgeClass() }}">{{ $entry->typeLabel() }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $entry->description }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    @if ($entry->category){{ $entry->category }}@else<span class="text-slate-400">Tanpa kategori</span>@endif
                                    @if ($entry->reference_no)
                                        &middot; <span class="font-mono text-[11px]">{{ $entry->reference_no }}</span>
                                    @endif
                                </p>
                                @if ($entry->note)
                                    <p class="mt-1 max-w-xs whitespace-pre-line text-xs text-slate-400">{{ $entry->note }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                <p class="font-semibold text-slate-800">{{ $entry->methodLabel() }}</p>
                                <p class="mt-0.5">{{ $entry->bank_code ? $entry->bankLabel() : '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $entry->isIn() ? 'text-emerald-700' : 'text-slate-300' }}">
                                {{ $entry->isIn() ? 'Rp '.NumberInput::rupiah($entry->amount) : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $entry->isIn() ? 'text-slate-300' : 'text-rose-700' }}">
                                {{ $entry->isIn() ? '—' : 'Rp '.NumberInput::rupiah($entry->amount) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $runningBalance < 0 ? 'text-rose-700' : 'text-slate-900' }}">
                                Rp {{ NumberInput::rupiah($runningBalance) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada entri kas{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                                @if ($hasFilter)
                                    <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.cash') }}" class="font-semibold text-teal-700">reset filter</a>.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($entries->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $entries->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-slate-400">Laporan ini hanya membaca buku kas dan tidak mengubah stok maupun transaksi keuangan.</p>
@endsection
