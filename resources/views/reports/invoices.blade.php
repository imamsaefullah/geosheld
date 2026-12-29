@extends('layouts.app')

@section('title', 'Laporan Invoice & PI')

@section('content')
    @php
        use App\Support\NumberInput;

        $filters = $report['filters'];
        $summary = $report['summary'];
        $hasFilter = $filters['q'] !== ''
            || $filters['type'] !== ''
            || $filters['status'] !== ''
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-indigo-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Laporan
            </a>
            <span class="mt-3 block text-xs font-semibold uppercase tracking-widest text-indigo-600">Laporan Penjualan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Laporan Invoice &amp; PI</h1>
            <p class="mt-1.5 max-w-3xl text-sm text-slate-500">Daftar seluruh Invoice dan Proforma Invoice beserta nilai, jumlah yang sudah dibayar, sisa tagihan, dan status pembayarannya. Filter berdasarkan jenis dokumen, status, atau rentang tanggal.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.invoices.export', array_filter($filters)) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                </svg>
                Export CSV
            </a>
            @if (auth()->user()->canAccessFeature('payments.view'))
                <a href="{{ route('reports.receivables') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-amber-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-amber-500/20 transition hover:bg-amber-600">
                    Laporan Piutang
                </a>
            @endif
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-indigo-200 bg-indigo-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Total Nilai Invoice</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-indigo-900">Rp {{ NumberInput::rupiah($summary['invoice_total']) }}</p>
            <p class="mt-0.5 text-xs text-indigo-700">{{ number_format($summary['invoice_count'], 0, ',', '.') }} invoice &middot; {{ number_format($summary['invoice_unpaid_count'], 0, ',', '.') }} belum lunas</p>
        </div>
        <div class="rounded-2xl border border-violet-200 bg-violet-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-violet-600">Total Nilai PI</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-violet-900">Rp {{ NumberInput::rupiah($summary['pi_total']) }}</p>
            <p class="mt-0.5 text-xs text-violet-700">{{ number_format($summary['pi_count'], 0, ',', '.') }} PI &middot; {{ number_format($summary['pi_unpaid_count'], 0, ',', '.') }} belum lunas</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Sisa Tagihan Invoice</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-amber-900">Rp {{ NumberInput::rupiah($summary['invoice_outstanding']) }}</p>
            <p class="mt-0.5 text-xs text-amber-700">Dari invoice yang belum lunas</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sisa Tagihan PI</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($summary['pi_outstanding']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Sisa per dokumen PI</p>
        </div>
    </div>

    <div class="mb-5 flex items-start gap-2.5 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs leading-relaxed text-slate-500">
        <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
        </svg>
        <p>Ringkasan di atas adalah jumlah per dokumen. Untuk menghitung piutang bersih tanpa risiko hitung ganda antara PI dan Invoice, gunakan <a href="{{ route('payments.outstanding') }}" class="font-semibold text-indigo-700 hover:text-indigo-800">halaman Outstanding &amp; Piutang</a>.</p>
    </div>

    {{-- Filter --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('reports.invoices') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12" role="search">
            <div class="lg:col-span-4">
                <label for="invoice-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari</label>
                <input id="invoice-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="No. invoice, no. PI, customer, no. PO..." class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="invoice-type" class="mb-1.5 block text-xs font-medium text-slate-600">Jenis Dokumen</label>
                <select id="invoice-type" name="type" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                    <option value="">Semua Dokumen</option>
                    <option value="invoice" @selected($filters['type'] === 'invoice')>Invoice</option>
                    <option value="pi" @selected($filters['type'] === 'pi')>Proforma Invoice (PI)</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="invoice-status" class="mb-1.5 block text-xs font-medium text-slate-600">Status Pembayaran</label>
                <select id="invoice-status" name="status" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
                    <option value="">Semua Status</option>
                    <option value="unpaid" @selected($filters['status'] === 'unpaid')>Belum Bayar</option>
                    <option value="partial" @selected($filters['status'] === 'partial')>Dibayar Sebagian</option>
                    <option value="paid" @selected($filters['status'] === 'paid')>Lunas</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="invoice-date-from" class="mb-1.5 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="invoice-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="invoice-date-to" class="mb-1.5 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="invoice-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-500/15">
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 sm:col-span-2 lg:col-span-12">
                <p class="text-xs text-slate-500">Tanggal yang difilter adalah tanggal Invoice atau tanggal PI.</p>
                <div class="flex items-center gap-3">
                    @if ($hasFilter)
                        <a href="{{ route('reports.invoices') }}" class="text-xs font-semibold text-indigo-700 hover:text-indigo-800">Reset filter</a>
                    @endif
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Terapkan</button>
                </div>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Dokumen Penjualan</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $report['documents']->total() }} dokumen ditemukan. Klik nomor dokumen untuk membuka detailnya.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-1 text-indigo-700">Invoice</span>
                <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-1 text-violet-700">PI</span>
            </div>
        </div>

        {{-- Kartu dokumen: mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($report['documents'] as $row)
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $row['doc_type'] === 'invoice' ? 'bg-indigo-50 text-indigo-700' : 'bg-violet-50 text-violet-700' }}">{{ $row['type_label'] }}</span>
                                <span class="text-[11px] text-slate-400">{{ $row['subtitle'] }}</span>
                            </div>
                            <a href="{{ $row['url'] }}" class="mt-1 block break-all font-mono text-xs font-semibold {{ $row['doc_type'] === 'invoice' ? 'text-indigo-700 hover:text-indigo-800' : 'text-violet-700 hover:text-violet-800' }}">{{ $row['number'] }}</a>
                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $row['customer_name'] }}</p>
                            <p class="mt-0.5 text-xs tabular-nums text-slate-500">{{ $row['date']?->format('d/m/Y') }}@if ($row['po_no']) &middot; PO {{ $row['po_no'] }}@endif</p>
                        </div>
                        <span class="inline-flex flex-shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $row['status_class'] }}">{{ $row['status_label'] }}</span>
                    </div>
                    <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Total</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-slate-700">Rp {{ NumberInput::rupiah($row['total']) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Dibayar</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-emerald-700">Rp {{ NumberInput::rupiah($row['paid']) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Sisa</p>
                            <p class="mt-0.5 font-semibold tabular-nums {{ $row['remaining'] > 0.004 ? 'text-amber-800' : 'text-slate-500' }}">Rp {{ NumberInput::rupiah($row['remaining']) }}</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Tidak ada dokumen{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                    @if ($hasFilter)
                        <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.invoices') }}" class="font-semibold text-indigo-700">reset filter</a>.</p>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Tabel dokumen: desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Dokumen</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Customer / No. PO</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Tanggal</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Total</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Dibayar</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Sisa</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($report['documents'] as $row)
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $row['doc_type'] === 'invoice' ? 'bg-indigo-50 text-indigo-700' : 'bg-violet-50 text-violet-700' }}">{{ $row['type_label'] }}</span>
                                <a href="{{ $row['url'] }}" class="mt-1 block font-mono text-xs font-semibold {{ $row['doc_type'] === 'invoice' ? 'text-indigo-700 hover:text-indigo-800' : 'text-violet-700 hover:text-violet-800' }}">{{ $row['number'] }}</a>
                                <p class="mt-0.5 text-[11px] text-slate-400">{{ $row['subtitle'] }}</p>
                            </td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $row['customer_name'] }}</p>
                                @if ($row['po_no'])
                                    <p class="mt-0.5 text-xs text-slate-500">PO {{ $row['po_no'] }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $row['date']?->format('d/m/Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700 sm:px-6">Rp {{ NumberInput::rupiah($row['total']) }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-emerald-700 sm:px-6">Rp {{ NumberInput::rupiah($row['paid']) }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $row['remaining'] > 0.004 ? 'text-amber-800' : 'text-slate-400' }}">Rp {{ NumberInput::rupiah($row['remaining']) }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $row['status_class'] }}">{{ $row['status_label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Tidak ada dokumen{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                                @if ($hasFilter)
                                    <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.invoices') }}" class="font-semibold text-indigo-700">reset filter</a>.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($report['documents']->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $report['documents']->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-slate-400">Laporan ini hanya membaca data Invoice dan PI; tidak mengubah status pembayaran maupun dokumen.</p>
@endsection
