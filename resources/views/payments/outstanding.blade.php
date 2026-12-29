@extends('layouts.app')

@section('title', 'Outstanding & Piutang')

@section('content')
    @php
        use App\Support\NumberInput;

        $filters = $report['filters'];
        $summary = $report['summary'];
        $hasFilter = $filters['q'] !== '' || $filters['type'] !== '' || $filters['aging'] !== '';
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('payments.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-emerald-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Pembayaran
            </a>
            <span class="mt-3 block text-xs font-semibold uppercase tracking-widest text-amber-600">Keuangan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Outstanding &amp; Piutang</h1>
            <p class="mt-1.5 text-sm text-slate-500">Daftar sisa tagihan Invoice yang belum dibayar dan nilai PI yang belum ditagihkan lewat Invoice. Nilai Invoice yang belum lunas tidak dihitung dua kali pada PI.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('payments.outstanding.export', array_filter($filters)) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                </svg>
                Export CSV
            </a>
            @if (auth()->user()->canAccessFeature('payments.manage'))
                <a href="{{ route('payments.import') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                    Import Mutasi CSV
                </a>
            @endif
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Total Outstanding</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-amber-900">Rp {{ NumberInput::rupiah($summary['total_outstanding']) }}</p>
            <p class="mt-0.5 text-xs text-amber-700">Invoice belum lunas + PI belum ditagihkan</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Outstanding Invoice</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($summary['invoice_outstanding']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['invoice_count'], 0, ',', '.') }} invoice belum lunas</p>
        </div>
        <div class="rounded-2xl border border-violet-200 bg-violet-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-violet-600">PI Belum Ditagihkan</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-violet-900">Rp {{ NumberInput::rupiah($summary['pi_outstanding']) }}</p>
            <p class="mt-0.5 text-xs text-violet-700">{{ number_format($summary['pi_count'], 0, ',', '.') }} PI masih ada sisa belum ditagihkan</p>
        </div>
        <div class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">Jumlah Customer</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-sky-900">{{ number_format($summary['customer_count'], 0, ',', '.') }}</p>
            <p class="mt-0.5 text-xs text-sky-700">Customer memiliki outstanding</p>
        </div>
    </div>

    {{-- Umur piutang --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($agingBuckets as $bucketKey => $bucketLabel)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Umur {{ $bucketLabel }}</p>
                <p class="mt-1.5 text-lg font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($report['aging'][$bucketKey] ?? 0) }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filter --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('payments.outstanding') }}" class="grid gap-3 lg:grid-cols-12 lg:items-end" role="search">
            <div class="lg:col-span-5">
                <label for="outstanding-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari Customer / Nomor Dokumen / PO</label>
                <input
                    id="outstanding-q"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Nama customer, no. invoice, no. PI, no. PO..."
                    class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15"
                >
            </div>
            <div class="lg:col-span-3">
                <label for="outstanding-type" class="mb-1.5 block text-xs font-medium text-slate-600">Jenis Dokumen</label>
                <select id="outstanding-type" name="type" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Dokumen</option>
                    <option value="invoice" @selected($filters['type'] === 'invoice')>Invoice</option>
                    <option value="pi" @selected($filters['type'] === 'pi')>PI (belum ditagihkan)</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="outstanding-aging" class="mb-1.5 block text-xs font-medium text-slate-600">Umur Dokumen</label>
                <select id="outstanding-aging" name="aging" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Umur</option>
                    @foreach ($agingBuckets as $bucketKey => $bucketLabel)
                        <option value="{{ $bucketKey }}" @selected($filters['aging'] === $bucketKey)>{{ $bucketLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 lg:col-span-2 lg:justify-end">
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 lg:w-auto">Terapkan</button>
            </div>
            @if ($hasFilter)
                <div class="lg:col-span-12">
                    <a href="{{ route('payments.outstanding') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Reset semua filter</a>
                </div>
            @endif
        </form>
    </div>

    @if (! $hasFilter && $report['invoices'] === [] && $report['proforma_invoices'] === [])
        <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-8 text-center">
            <p class="text-sm font-semibold text-emerald-800">Tidak ada outstanding. Semua Invoice dan PI sudah lunas atau belum ada dokumen.</p>
        </div>
    @endif

    {{-- Ringkasan per customer --}}
    @if ($report['customers'] !== [])
        <div class="mb-5 rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 p-5 sm:p-6">
                <h2 class="text-base font-semibold text-slate-900">Outstanding per Customer</h2>
                <p class="mt-1 text-sm text-slate-500">Total sisa tagihan setiap customer dari Invoice dan PI yang belum ditagihkan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 sm:px-6">Customer</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Outstanding Invoice</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">PI Belum Ditagihkan</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Total Outstanding</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Dokumen</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Umur Tertua</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($report['customers'] as $customer)
                            <tr class="align-top">
                                <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $customer['customer_name'] }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700 sm:px-6">Rp {{ NumberInput::rupiah($customer['invoice_outstanding']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700 sm:px-6">Rp {{ NumberInput::rupiah($customer['pi_outstanding']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">Rp {{ NumberInput::rupiah($customer['total_outstanding']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                    {{ $customer['invoice_count'] }} Invoice &middot; {{ $customer['pi_count'] }} PI
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                    {{ $customer['oldest_days'] }} hari <span class="text-slate-400">({{ $customer['oldest_label'] }})</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Outstanding Invoice --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Outstanding Invoice</h2>
                <p class="mt-1 text-sm text-slate-500">Invoice yang belum lunas beserta sisa tagihannya. Umur dihitung dari tanggal invoice.</p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">{{ count($report['invoices']) }} invoice</span>
        </div>

        @if ($report['invoices'] === [])
            <div class="px-5 py-10 text-center sm:px-6">
                <p class="text-sm font-medium text-slate-700">{{ $hasFilter ? 'Tidak ada outstanding invoice yang cocok dengan filter.' : 'Tidak ada outstanding invoice.' }}</p>
            </div>
        @else
            {{-- Mobile cards --}}
            <div class="divide-y divide-slate-100 lg:hidden">
                @foreach ($report['invoices'] as $row)
                    @php $invoice = $row['invoice']; @endphp
                    <div class="p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('invoices.show', $invoice) }}" class="break-all font-mono text-xs font-semibold text-sky-700 hover:text-sky-800">{{ $invoice->invoice_no }}</a>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $invoice->customer_name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $invoice->typeLabel() }} &middot; {{ $invoice->invoice_date?->format('d/m/Y') }}</p>
                            </div>
                            <span class="inline-flex flex-shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $row['status_class'] }}">{{ $row['status_label'] }}</span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Total</p>
                                <p class="mt-0.5 font-semibold tabular-nums text-slate-700">Rp {{ NumberInput::rupiah($row['total']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Dibayar</p>
                                <p class="mt-0.5 font-semibold tabular-nums text-emerald-700">Rp {{ NumberInput::rupiah($row['paid']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Outstanding</p>
                                <p class="mt-0.5 text-sm font-semibold tabular-nums text-amber-800">Rp {{ NumberInput::rupiah($row['remaining']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Umur</p>
                                <p class="mt-0.5 font-semibold text-slate-700">{{ $row['age_days'] }} hari ({{ $row['age_label'] }})</p>
                            </div>
                        </div>
                        @if (auth()->user()->canAccessFeature('payments.manage'))
                            <div class="mt-3 flex flex-wrap gap-2">
                                <a href="{{ route('payments.create', ['invoice' => $invoice->id]) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">Catat Pembayaran</a>
                                <a href="{{ route('invoices.show', $invoice) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Lihat Invoice</a>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 sm:px-6">Invoice</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Customer</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Tanggal / Umur</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Total</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Dibayar</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Outstanding</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($report['invoices'] as $row)
                            @php $invoice = $row['invoice']; @endphp
                            <tr class="align-top transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                    <a href="{{ route('invoices.show', $invoice) }}" class="font-mono text-xs font-semibold text-sky-700 transition hover:text-sky-800">{{ $invoice->invoice_no }}</a>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $invoice->typeLabel() }}</p>
                                </td>
                                <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">
                                    {{ $invoice->customer_name }}
                                    @if ($invoice->proformaInvoice)
                                        <p class="mt-0.5 text-xs font-normal text-slate-500">PI {{ $invoice->proformaInvoice->pi_no }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                    <span class="tabular-nums">{{ $invoice->invoice_date?->format('d/m/Y') }}</span>
                                    <p class="mt-0.5 text-slate-400">{{ $row['age_days'] }} hari &middot; {{ $row['age_label'] }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700 sm:px-6">Rp {{ NumberInput::rupiah($row['total']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-emerald-700 sm:px-6">Rp {{ NumberInput::rupiah($row['paid']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-amber-800 sm:px-6">Rp {{ NumberInput::rupiah($row['remaining']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $row['status_class'] }}">{{ $row['status_label'] }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('invoices.show', $invoice) }}" class="font-semibold text-slate-600 transition hover:text-slate-800">Lihat</a>
                                        @if (auth()->user()->canAccessFeature('payments.manage'))
                                            <a href="{{ route('payments.create', ['invoice' => $invoice->id]) }}" class="font-semibold text-emerald-700 transition hover:text-emerald-800">Catat Bayar</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Outstanding PI (belum ditagihkan) --}}
    <div class="rounded-2xl border border-violet-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">PI Belum Ditagihkan</h2>
                <p class="mt-1 text-sm text-slate-500">Sisa nilai PI yang belum tertutup Invoice. Bila sisa PI sudah ditagihkan lewat Invoice, tagihannya tampil di daftar Outstanding Invoice di atas agar tidak dihitung dua kali.</p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">{{ count($report['proforma_invoices']) }} PI</span>
        </div>

        @if ($report['proforma_invoices'] === [])
            <div class="px-5 py-10 text-center sm:px-6">
                <p class="text-sm font-medium text-slate-700">{{ $hasFilter ? 'Tidak ada PI belum ditagihkan yang cocok dengan filter.' : 'Tidak ada PI yang belum ditagihkan.' }}</p>
            </div>
        @else
            {{-- Mobile cards --}}
            <div class="divide-y divide-slate-100 lg:hidden">
                @foreach ($report['proforma_invoices'] as $row)
                    @php $pi = $row['pi']; @endphp
                    <div class="p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('proforma-invoices.show', $pi) }}" class="break-all font-mono text-xs font-semibold text-violet-700 hover:text-violet-800">{{ $pi->pi_no }}</a>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $pi->customer_name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $pi->pi_date?->format('d/m/Y') }} &middot; {{ $row['invoice_count'] }} invoice terkait</p>
                            </div>
                            <span class="inline-flex flex-shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $pi->paymentStatusBadgeClass() }}">{{ $pi->paymentStatusLabel() }}</span>
                        </div>
                        <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Total PI</p>
                                <p class="mt-0.5 font-semibold tabular-nums text-slate-700">Rp {{ NumberInput::rupiah($row['total']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Dibayar</p>
                                <p class="mt-0.5 font-semibold tabular-nums text-emerald-700">Rp {{ NumberInput::rupiah($row['paid']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Belum Ditagihkan</p>
                                <p class="mt-0.5 text-sm font-semibold tabular-nums text-violet-800">Rp {{ NumberInput::rupiah($row['unbilled']) }}</p>
                            </div>
                            <div>
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Umur</p>
                                <p class="mt-0.5 font-semibold text-slate-700">{{ $row['age_days'] }} hari ({{ $row['age_label'] }})</p>
                            </div>
                        </div>
                        <p class="mt-2 text-[11px] leading-relaxed text-slate-500">Sisa PI Rp {{ NumberInput::rupiah($row['remaining']) }}; sudah ditagihkan lewat invoice Rp {{ NumberInput::rupiah($row['invoiced_outstanding']) }}.</p>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a href="{{ route('proforma-invoices.show', $pi) }}" class="inline-flex items-center justify-center rounded-xl bg-violet-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-violet-700">Lihat PI</a>
                            @if (auth()->user()->canAccessFeature('payments.manage'))
                                <a href="{{ route('payments.create', ['pi' => $pi->id]) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Catat Pembayaran</a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Desktop table --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 sm:px-6">PI</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Customer</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Tanggal / Umur</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Total PI</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Dibayar</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Belum Ditagihkan</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Invoice Terkait</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($report['proforma_invoices'] as $row)
                            @php $pi = $row['pi']; @endphp
                            <tr class="align-top transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                    <a href="{{ route('proforma-invoices.show', $pi) }}" class="font-mono text-xs font-semibold text-violet-700 transition hover:text-violet-800">{{ $pi->pi_no }}</a>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $pi->paymentStatusLabel() }}</p>
                                </td>
                                <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $pi->customer_name }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                    <span class="tabular-nums">{{ $pi->pi_date?->format('d/m/Y') }}</span>
                                    <p class="mt-0.5 text-slate-400">{{ $row['age_days'] }} hari &middot; {{ $row['age_label'] }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-700 sm:px-6">Rp {{ NumberInput::rupiah($row['total']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-emerald-700 sm:px-6">Rp {{ NumberInput::rupiah($row['paid']) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-violet-800 sm:px-6">
                                    Rp {{ NumberInput::rupiah($row['unbilled']) }}
                                    <p class="mt-0.5 text-[11px] font-normal text-slate-400">Sisa PI Rp {{ NumberInput::rupiah($row['remaining']) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                    {{ $row['invoice_count'] }} invoice
                                    @if ($row['invoiced_outstanding'] > 0.004)
                                        <p class="mt-0.5 text-slate-400">Outstanding Rp {{ NumberInput::rupiah($row['invoiced_outstanding']) }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('proforma-invoices.show', $pi) }}" class="font-semibold text-slate-600 transition hover:text-slate-800">Lihat</a>
                                        @if (auth()->user()->canAccessFeature('payments.manage'))
                                            <a href="{{ route('payments.create', ['pi' => $pi->id]) }}" class="font-semibold text-emerald-700 transition hover:text-emerald-800">Catat Bayar</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
