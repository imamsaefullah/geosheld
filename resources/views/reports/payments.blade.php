@extends('layouts.app')

@section('title', 'Laporan Pembayaran Customer')

@section('content')
    @php
        use App\Support\NumberInput;
        use Illuminate\Support\Carbon;

        $filters = $report['filters'];
        $summary = $report['summary'];
        $hasFilter = $filters['q'] !== ''
            || $filters['bank'] !== ''
            || $filters['method'] !== ''
            || $filters['status'] !== ''
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <a href="{{ route('reports.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-emerald-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Laporan
            </a>
            <span class="mt-3 block text-xs font-semibold uppercase tracking-widest text-emerald-600">Laporan Keuangan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Laporan Pembayaran Customer</h1>
            <p class="mt-1.5 max-w-3xl text-sm text-slate-500">Rekap penerimaan pembayaran customer berdasarkan periode, bank sumber mutasi, metode pembayaran, dan status alokasi ke Invoice atau PI. Termasuk kredit customer yang belum dialokasikan.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reports.payments.export', array_filter($filters)) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                </svg>
                Export CSV
            </a>
            <a href="{{ route('payments.index') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                Halaman Pembayaran
            </a>
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Penerimaan{{ $hasFilter ? ' (sesuai filter)' : '' }}</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($summary['total']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['count'], 0, ',', '.') }} transaksi pembayaran</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Sudah Dialokasikan</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-800">Rp {{ NumberInput::rupiah($summary['allocated']) }}</p>
            <p class="mt-0.5 text-xs text-emerald-700">Terhubung ke Invoice / PI</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Belum Dialokasikan</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-amber-800">Rp {{ NumberInput::rupiah($summary['unallocated']) }}</p>
            <p class="mt-0.5 text-xs text-amber-700">Kredit customer / uang muka</p>
        </div>
        <div class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">Periode</p>
            <p class="mt-1.5 text-sm font-semibold tabular-nums text-sky-900">
                @if ($filters['date_from'] !== '' || $filters['date_to'] !== '')
                    {{ $filters['date_from'] !== '' ? Carbon::parse($filters['date_from'])->format('d/m/Y') : '…' }}
                    &ndash;
                    {{ $filters['date_to'] !== '' ? Carbon::parse($filters['date_to'])->format('d/m/Y') : '…' }}
                @else
                    Semua tanggal
                @endif
            </p>
            <p class="mt-0.5 text-xs text-sky-700">
                {{ $filters['bank'] !== '' ? ($banks[$filters['bank']] ?? strtoupper($filters['bank'])) : 'Semua bank' }}
                &middot;
                {{ $filters['method'] !== '' ? ($methods[$filters['method']] ?? $filters['method']) : 'Semua metode' }}
            </p>
        </div>
    </div>

    {{-- Rekap bank & metode --}}
    @if ($report['by_bank'] !== [] || $report['by_method'] !== [])
        <div class="mb-5 grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-sm font-semibold text-slate-900">Rekap per Bank Sumber Mutasi</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Total penerimaan yang masuk melalui masing-masing bank.</p>
                </div>
                @if ($report['by_bank'] === [])
                    <p class="px-5 py-6 text-center text-sm text-slate-500 sm:px-6">Belum ada data bank untuk filter ini.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($report['by_bank'] as $group)
                            <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-800">{{ $group['label'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ number_format($group['count'], 0, ',', '.') }} transaksi</p>
                                </div>
                                <p class="flex-shrink-0 text-right text-sm font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($group['total']) }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 class="text-sm font-semibold text-slate-900">Rekap per Metode Pembayaran</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Total penerimaan berdasarkan metode pembayaran yang dicatat.</p>
                </div>
                @if ($report['by_method'] === [])
                    <p class="px-5 py-6 text-center text-sm text-slate-500 sm:px-6">Belum ada data metode untuk filter ini.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($report['by_method'] as $group)
                            <li class="flex items-center justify-between gap-3 px-5 py-3 sm:px-6">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-800">{{ $group['label'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ number_format($group['count'], 0, ',', '.') }} transaksi</p>
                                </div>
                                <p class="flex-shrink-0 text-right text-sm font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($group['total']) }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    @endif

    {{-- Filter --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('reports.payments') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end" role="search">
            <div class="lg:col-span-3">
                <label for="report-payment-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari</label>
                <input id="report-payment-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="No. pembayaran, customer, referensi..." class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="report-payment-bank" class="mb-1.5 block text-xs font-medium text-slate-600">Bank</label>
                <select id="report-payment-bank" name="bank" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Bank</option>
                    @foreach ($banks as $bankKey => $bankLabel)
                        <option value="{{ $bankKey }}" @selected($filters['bank'] === $bankKey)>{{ $bankLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="report-payment-method" class="mb-1.5 block text-xs font-medium text-slate-600">Metode</label>
                <select id="report-payment-method" name="method" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Metode</option>
                    @foreach ($methods as $methodKey => $methodLabel)
                        <option value="{{ $methodKey }}" @selected($filters['method'] === $methodKey)>{{ $methodLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="report-payment-status" class="mb-1.5 block text-xs font-medium text-slate-600">Status Alokasi</label>
                <select id="report-payment-status" name="status" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Status</option>
                    <option value="allocated" @selected($filters['status'] === 'allocated')>Teralokasi penuh</option>
                    <option value="partial" @selected($filters['status'] === 'partial')>Teralokasi sebagian</option>
                    <option value="unallocated" @selected($filters['status'] === 'unallocated')>Belum dialokasikan</option>
                </select>
            </div>
            <div class="lg:col-span-3">
                <label for="report-payment-date-from" class="mb-1.5 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="report-payment-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <label for="report-payment-date-to" class="mb-1.5 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="report-payment-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3 sm:col-span-2 lg:col-span-12">
                <p class="text-xs text-slate-500">Filter diterapkan pada ringkasan, rekap bank/metode, daftar transaksi, dan file CSV.</p>
                <div class="flex items-center gap-3">
                    @if ($hasFilter)
                        <a href="{{ route('reports.payments') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Reset filter</a>
                    @endif
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Terapkan</button>
                </div>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Pembayaran</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $report['payments']->total() }} pembayaran ditemukan. Urutan terbaru di atas.</p>
            </div>
            @if ($filters['date_from'] !== '' || $filters['date_to'] !== '')
                <span class="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold tabular-nums text-emerald-700">
                    {{ $filters['date_from'] !== '' ? Carbon::parse($filters['date_from'])->format('d/m/Y') : '…' }}
                    &ndash;
                    {{ $filters['date_to'] !== '' ? Carbon::parse($filters['date_to'])->format('d/m/Y') : '…' }}
                </span>
            @endif
        </div>

        {{-- Kartu pembayaran: mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($report['payments'] as $payment)
                @php
                    $allocated = $payment->allocatedAmount();
                    $remaining = $payment->remainingAmount();
                    $badgeClass = $payment->isFullyAllocated()
                        ? 'bg-emerald-50 text-emerald-700'
                        : ($allocated > 0.004 ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700');
                @endphp
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('payments.show', $payment) }}" class="break-all font-mono text-xs font-semibold text-emerald-700 hover:text-emerald-800">{{ $payment->payment_no }}</a>
                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $payment->customer_name }}</p>
                        </div>
                        <span class="inline-flex flex-shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badgeClass }}">{{ $payment->allocationStatusLabel() }}</span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-500">
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Tanggal</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-slate-700">{{ $payment->payment_date?->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Bank / Metode</p>
                            <p class="mt-0.5 font-semibold text-slate-700">{{ $payment->bankLabel() }} &middot; {{ $payment->methodLabel() }}</p>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Jumlah</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($payment->amount) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Teralokasi</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-emerald-700">Rp {{ NumberInput::rupiah($allocated) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Sisa</p>
                            <p class="mt-0.5 font-semibold tabular-nums {{ $remaining > 0.004 ? 'text-amber-800' : 'text-slate-400' }}">Rp {{ NumberInput::rupiah($remaining) }}</p>
                        </div>
                    </div>
                    @if ($payment->reference_no || $payment->note)
                        <p class="mt-2 text-xs text-slate-500">
                            @if ($payment->reference_no)Ref: <span class="font-mono text-[11px] font-semibold text-slate-700">{{ $payment->reference_no }}</span>@endif
                            @if ($payment->reference_no && $payment->note) &middot; @endif
                            @if ($payment->note){{ $payment->note }}@endif
                        </p>
                    @endif
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Belum ada pembayaran{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                    @if ($hasFilter)
                        <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.payments') }}" class="font-semibold text-emerald-700">reset filter</a>.</p>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- Tabel pembayaran: desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">No. Pembayaran</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Tanggal</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Customer</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Bank / Metode / Referensi</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Alokasi Invoice / PI</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Jumlah</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($report['payments'] as $payment)
                        @php
                            $allocated = $payment->allocatedAmount();
                            $remaining = $payment->remainingAmount();
                            $badgeClass = $payment->isFullyAllocated()
                                ? 'bg-emerald-50 text-emerald-700'
                                : ($allocated > 0.004 ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700');
                        @endphp
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <a href="{{ route('payments.show', $payment) }}" class="font-mono text-xs font-semibold text-emerald-700 transition hover:text-emerald-800">{{ $payment->payment_no }}</a>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $payment->payment_date?->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $payment->customer_name }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                <p class="font-semibold text-slate-800">{{ $payment->bankLabel() }} &middot; {{ $payment->methodLabel() }}</p>
                                @if ($payment->reference_no)
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $payment->reference_no }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                @if ($payment->allocations->isEmpty())
                                    <span class="font-medium text-amber-700">Belum dialokasikan</span>
                                @else
                                    <ul class="space-y-1">
                                        @foreach ($payment->allocations as $allocation)
                                            <li class="whitespace-nowrap">
                                                @if ($allocation->invoice)
                                                    <a href="{{ route('invoices.show', $allocation->invoice) }}" class="font-semibold text-sky-700 hover:text-sky-800">INV {{ $allocation->invoice->invoice_no }}</a>
                                                @elseif ($allocation->proformaInvoice)
                                                    <a href="{{ route('proforma-invoices.show', $allocation->proformaInvoice) }}" class="font-semibold text-violet-700 hover:text-violet-800">PI {{ $allocation->proformaInvoice->pi_no }}</a>
                                                @else
                                                    <span class="text-slate-400">Dokumen terhapus</span>
                                                @endif
                                                <span class="tabular-nums text-slate-500">&middot; Rp {{ NumberInput::rupiah($allocation->amount) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if (! $payment->isFullyAllocated())
                                        <p class="mt-1 font-medium text-amber-700">Sisa Rp {{ NumberInput::rupiah($remaining) }}</p>
                                    @endif
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">Rp {{ NumberInput::rupiah($payment->amount) }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badgeClass }}">{{ $payment->allocationStatusLabel() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada pembayaran{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                                @if ($hasFilter)
                                    <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau <a href="{{ route('reports.payments') }}" class="font-semibold text-emerald-700">reset filter</a>.</p>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($report['payments']->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $report['payments']->links() }}
            </div>
        @endif
    </div>

    <p class="mt-4 text-xs text-slate-400">Laporan ini hanya membaca data pembayaran dan alokasi; tidak mengubah stok, status dokumen, maupun transaksi.</p>
@endsection
