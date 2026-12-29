@extends('layouts.app')

@section('title', 'Pembayaran & Laporan')

@section('content')
    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-emerald-600">Keuangan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Pembayaran &amp; Laporan</h1>
            <p class="mt-1.5 text-sm text-slate-500">Catat penerimaan pembayaran dari mutasi bank atau bukti transfer, lalu alokasikan ke Invoice atau PI secara penuh maupun sebagian. Alokasi otomatis memperbarui status pembayaran dokumen.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('payments.outstanding') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-amber-300 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-800 transition hover:border-amber-400 hover:bg-amber-100">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 9v4M12 17h.01M10.3 4.6 3.2 17a2 2 0 0 0 1.7 3h14.2a2 2 0 0 0 1.7-3L13.7 4.6a2 2 0 0 0-3.4 0Z" />
                </svg>
                Outstanding / Piutang
            </a>
            @if (auth()->user()->canAccessFeature('payments.manage'))
                <a href="{{ route('payments.import') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-sky-300 bg-white px-4 py-2.5 text-sm font-semibold text-sky-700 transition hover:border-sky-400 hover:bg-sky-50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 16V4M7 9l5-5 5 5M4 20h16" />
                    </svg>
                    Import Mutasi CSV
                </a>
                <a href="{{ route('payments.create') }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Catat Pembayaran
                </a>
            @endif
        </div>
    </div>

    {{-- Ringkasan laporan sesuai filter --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Penerimaan</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">Rp {{ \App\Support\NumberInput::rupiah($summary['total']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['count'], 0, ',', '.') }} transaksi pembayaran</p>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Sudah Dialokasikan</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-800">Rp {{ \App\Support\NumberInput::rupiah($summary['allocated']) }}</p>
            <p class="mt-0.5 text-xs text-emerald-700">Terhubung ke Invoice / PI</p>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Belum Dialokasikan</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-amber-800">Rp {{ \App\Support\NumberInput::rupiah($summary['unallocated']) }}</p>
            <p class="mt-0.5 text-xs text-amber-700">Kredit customer / uang muka</p>
        </div>
        <div class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">Filter Aktif</p>
            <p class="mt-1.5 break-words text-sm font-semibold text-sky-900">
                {{ $filters['bank'] !== '' ? ($banks[$filters['bank']] ?? strtoupper($filters['bank'])) : 'Semua Bank' }}
                &middot;
                {{ match ($filters['status']) {
                    'allocated' => 'Teralokasi penuh',
                    'partial' => 'Teralokasi sebagian',
                    'unallocated' => 'Belum dialokasikan',
                    default => 'Semua Status',
                } }}
            </p>
            <p class="mt-0.5 text-xs text-sky-700">
                @if ($filters['date_from'] !== '' || $filters['date_to'] !== '')
                    {{ $filters['date_from'] !== '' ? \Illuminate\Support\Carbon::parse($filters['date_from'])->format('d/m/Y') : '…' }}
                    &ndash;
                    {{ $filters['date_to'] !== '' ? \Illuminate\Support\Carbon::parse($filters['date_to'])->format('d/m/Y') : '…' }}
                @else
                    Semua tanggal
                @endif
            </p>
        </div>
    </div>

    {{-- Filter laporan --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('payments.index') }}" class="grid gap-3 lg:grid-cols-12 lg:items-end" role="search">
            <div class="lg:col-span-3">
                <label for="filter-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari</label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="No. pembayaran, customer, no. invoice, referensi..."
                    class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15"
                >
            </div>
            <div class="lg:col-span-2">
                <label for="filter-bank" class="mb-1.5 block text-xs font-medium text-slate-600">Bank Sumber Mutasi</label>
                <select id="filter-bank" name="bank" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Bank</option>
                    @foreach ($banks as $bankKey => $bankLabel)
                        <option value="{{ $bankKey }}" @selected($filters['bank'] === $bankKey)>{{ $bankLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="filter-status" class="mb-1.5 block text-xs font-medium text-slate-600">Status Alokasi</label>
                <select id="filter-status" name="status" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Status</option>
                    <option value="allocated" @selected($filters['status'] === 'allocated')>Teralokasi penuh</option>
                    <option value="partial" @selected($filters['status'] === 'partial')>Teralokasi sebagian</option>
                    <option value="unallocated" @selected($filters['status'] === 'unallocated')>Belum dialokasikan</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="filter-date-from" class="mb-1.5 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="filter-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="filter-date-to" class="mb-1.5 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="filter-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="flex items-center gap-2 lg:col-span-1 lg:justify-end">
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 lg:w-auto">Terapkan</button>
            </div>
            @if ($filters['q'] !== '' || $filters['bank'] !== '' || $filters['status'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '')
                <div class="lg:col-span-12">
                    <a href="{{ route('payments.index') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Reset semua filter &amp; tampilkan semua pembayaran</a>
                </div>
            @endif
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Laporan Pembayaran</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $payments->total() }} pembayaran ditemukan. Kolom alokasi menampilkan nomor Invoice/PI yang dibayar pada transaksi tersebut.</p>
            </div>
        </div>

        {{-- Kartu pembayaran: mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($payments as $payment)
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
                        <span class="inline-flex flex-shrink-0 items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badgeClass }}">
                            {{ $payment->allocationStatusLabel() }}
                        </span>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-500">
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Tanggal</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-slate-700">{{ $payment->payment_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Bank / Metode</p>
                            <p class="mt-0.5 font-semibold text-slate-700">{{ $payment->bankLabel() }} &middot; {{ $payment->methodLabel() }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex items-end justify-between gap-3">
                        <div class="min-w-0 text-xs text-slate-500">
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Alokasi</p>
                            @if ($payment->allocations->isEmpty())
                                <p class="mt-0.5 font-medium text-amber-700">Belum dialokasikan</p>
                            @else
                                <ul class="mt-1 space-y-0.5">
                                    @foreach ($payment->allocations as $allocation)
                                        <li class="truncate">
                                            @if ($allocation->invoice)
                                                <a href="{{ route('invoices.show', $allocation->invoice) }}" class="font-semibold text-sky-700 hover:text-sky-800">INV {{ $allocation->invoice->invoice_no }}</a>
                                            @elseif ($allocation->proformaInvoice)
                                                <a href="{{ route('proforma-invoices.show', $allocation->proformaInvoice) }}" class="font-semibold text-violet-700 hover:text-violet-800">PI {{ $allocation->proformaInvoice->pi_no }}</a>
                                            @else
                                                <span class="text-slate-400">Dokumen terhapus</span>
                                            @endif
                                            <span class="tabular-nums text-slate-600">&middot; Rp {{ \App\Support\NumberInput::rupiah($allocation->amount) }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if (! $payment->isFullyAllocated())
                                    <p class="mt-1 font-medium text-amber-700">Sisa Rp {{ \App\Support\NumberInput::rupiah($remaining) }}</p>
                                @endif
                            @endif
                        </div>
                        <div class="flex-shrink-0 text-right">
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Jumlah</p>
                            <p class="text-base font-semibold tabular-nums text-slate-900">Rp {{ \App\Support\NumberInput::rupiah($payment->amount) }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <a href="{{ route('payments.show', $payment) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">Detail</a>
                        @if (auth()->user()->canAccessFeature('payments.manage'))
                            <a href="{{ route('payments.edit', $payment) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('payments.destroy', $payment) }}" data-submit-guard data-confirm="Hapus pembayaran {{ $payment->payment_no }}? Alokasi ke Invoice/PI akan dilepas dan status dokumen dihitung ulang." data-loading-text="Menghapus...">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                                    <span data-button-label>Hapus</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Belum ada pembayaran{{ $filters['q'] !== '' || $filters['bank'] !== '' || $filters['status'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '' ? ' yang cocok dengan filter' : '' }}.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($filters['q'] !== '' || $filters['bank'] !== '' || $filters['status'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '')
                            Coba ubah filter atau <a href="{{ route('payments.index') }}" class="font-semibold text-emerald-700">reset filter</a>.
                        @elseif (auth()->user()->canAccessFeature('payments.manage'))
                            Klik <a href="{{ route('payments.create') }}" class="font-semibold text-emerald-700">Catat Pembayaran</a> untuk memulai.
                        @else
                            Hubungi admin untuk mencatat pembayaran.
                        @endif
                    </p>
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
                        <th scope="col" class="px-5 py-3 sm:px-6">Bank / Referensi</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Jumlah</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Alokasi Invoice / PI</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($payments as $payment)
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
                                <p class="mt-0.5 text-xs text-slate-400">{{ $payment->methodLabel() }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $payment->payment_date->format('d/m/Y') }}</td>
                            <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $payment->customer_name }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                <p class="font-semibold text-slate-800">{{ $payment->bankLabel() }}</p>
                                @if ($payment->reference_no)
                                    <p class="mt-0.5 font-mono text-[11px] text-slate-500">{{ $payment->reference_no }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">Rp {{ \App\Support\NumberInput::rupiah($payment->amount) }}</td>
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
                                                <span class="tabular-nums text-slate-500">&middot; Rp {{ \App\Support\NumberInput::rupiah($allocation->amount) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if (! $payment->isFullyAllocated())
                                        <p class="mt-1 font-medium text-amber-700">Sisa Rp {{ \App\Support\NumberInput::rupiah($remaining) }}</p>
                                    @endif
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badgeClass }}">{{ $payment->allocationStatusLabel() }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('payments.show', $payment) }}" class="font-semibold text-emerald-700 transition hover:text-emerald-800">Detail</a>
                                    @if (auth()->user()->canAccessFeature('payments.manage'))
                                        <a href="{{ route('payments.edit', $payment) }}" class="font-semibold text-slate-600 transition hover:text-slate-800">Edit</a>
                                        <form method="POST" action="{{ route('payments.destroy', $payment) }}" data-submit-guard data-confirm="Hapus pembayaran {{ $payment->payment_no }}? Alokasi ke Invoice/PI akan dilepas dan status dokumen dihitung ulang." data-loading-text="Menghapus...">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-rose-600 transition hover:text-rose-700" data-loading-text="Menghapus...">
                                                <span data-button-label>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada pembayaran{{ $filters['q'] !== '' || $filters['bank'] !== '' || $filters['status'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '' ? ' yang cocok dengan filter' : '' }}.</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($filters['q'] !== '' || $filters['bank'] !== '' || $filters['status'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '')
                                        Coba ubah filter atau <a href="{{ route('payments.index') }}" class="font-semibold text-emerald-700">reset filter</a>.
                                    @elseif (auth()->user()->canAccessFeature('payments.manage'))
                                        Klik <a href="{{ route('payments.create') }}" class="font-semibold text-emerald-700">Catat Pembayaran</a> untuk memulai.
                                    @else
                                        Hubungi admin untuk mencatat pembayaran.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($payments->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
@endsection
