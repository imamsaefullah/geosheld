@extends('layouts.app')

@section('title', $tab === 'pi' ? 'Proforma Invoice (PI)' : ($tab === 'po' ? 'Rekap PO Masuk' : 'Invoice'))

@section('content')
    @php
        $tabEyebrow = $tab === 'pi' ? 'Penjualan' : ($tab === 'po' ? 'Pesanan Masuk' : 'Penjualan');
        $tabAccent = $tab === 'pi' ? 'text-violet-600' : ($tab === 'po' ? 'text-emerald-600' : 'text-sky-600');
        $tabHeading = $tab === 'pi' ? 'Proforma Invoice (PI)' : ($tab === 'po' ? 'Rekap PO Masuk' : 'Invoice');
        $tabDescription = $tab === 'pi'
            ? 'Buat PI sebagai induk transaksi, lalu terbitkan Invoice dan Faktur Pajak dari PI tersebut.'
            : ($tab === 'po'
                ? 'Rekap Purchase Order (PO) yang masuk dari customer ke perusahaan sebagai rujukan PI atau Invoice.'
                : 'Buat, kelola, dan cetak invoice penjualan PT Sanchuan Packing Indonesia.');
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest {{ $tabAccent }}">{{ $tabEyebrow }}</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">{{ $tabHeading }}</h1>
            <p class="mt-1.5 text-sm text-slate-500">{{ $tabDescription }}</p>
        </div>
        @if (auth()->user()->canAccessFeature('invoices.manage'))
            @if ($tab === 'pi')
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('proforma-invoices.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-violet-600/20 transition hover:bg-violet-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Buat PI
                    </a>
                </div>
            @elseif ($tab === 'po')
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('purchase-orders.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Tambah PO Masuk
                    </a>
                </div>
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('invoices.create') }}#referensi" class="inline-flex items-center justify-center gap-2 rounded-full border border-sky-200 bg-white px-4 py-2.5 text-sm font-semibold text-sky-700 shadow-sm transition hover:border-sky-300 hover:bg-sky-50">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
                        </svg>
                        Buat dari Referensi
                    </a>
                    <a href="{{ route('invoices.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12h14" />
                        </svg>
                        Buat Invoice
                    </a>
                </div>
            @endif
        @endif
    </div>

    @include('invoices._tabs', ['activeTab' => $tab, 'invoiceCount' => $invoiceCount, 'piCount' => $piCount, 'poCount' => $poCount ?? 0])

    @if ($tab === 'pi')
        @include('proforma-invoices._index', ['proformaInvoices' => $proformaInvoices, 'search' => $search])
    @elseif ($tab === 'po')
        @include('purchase-orders._index', ['purchaseOrders' => $purchaseOrders, 'search' => $search])
    @else
        @if (($readyReferenceCount ?? 0) > 0 && auth()->user()->canAccessFeature('invoices.manage'))
            <a href="{{ route('invoices.create') }}#referensi" class="mb-5 flex flex-col gap-3 rounded-2xl border border-sky-200 bg-sky-50/70 p-4 shadow-sm transition hover:border-sky-300 hover:bg-sky-50 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                <div class="flex items-start gap-3">
                    <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-white text-sky-600 shadow-sm">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">{{ $readyReferenceCount }} referensi surat jalan siap ditagih</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-slate-600">Buat invoice langsung dari mutasi barang keluar. Customer, tanggal, nomor surat jalan, dan barang terisi otomatis &mdash; stok tidak dikurangi lagi.</p>
                    </div>
                </div>
                <span class="inline-flex flex-shrink-0 items-center justify-center gap-1.5 rounded-full bg-sky-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                    Pilih Referensi
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 12h14M13 6l6 6-6 6" />
                    </svg>
                </span>
            </a>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Daftar Invoice</h2>
                    <p class="mt-1 text-sm text-slate-500">Total {{ $invoices->total() }} invoice ditemukan.</p>
                </div>
                <form method="GET" action="{{ route('invoices.index') }}" class="flex w-full gap-2 sm:w-auto" role="search">
                    <div class="relative flex-1 sm:w-72">
                        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="m20 20-3.5-3.5" />
                        </svg>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari invoice, customer, PO..."
                            aria-label="Cari invoice"
                            class="block w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                        >
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Cari</button>
                </form>
            </div>

            {{-- Kartu invoice: tampilan mobile & tablet --}}
            <div class="divide-y divide-slate-100 bg-white lg:hidden">
                @forelse ($invoices as $invoice)
                    <div class="p-4 sm:p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="break-all font-mono text-xs font-semibold text-sky-700">{{ $invoice->invoice_no }}</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $invoice->customer_name }}</p>
                                @if ($invoice->invoice_type !== \App\Models\Invoice::TYPE_FULL)
                                    <span class="mt-1 inline-flex items-center rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-semibold text-violet-700">{{ $invoice->typeLabel() }}</span>
                                @endif
                            </div>
                            <div class="flex flex-shrink-0 flex-col items-end gap-1">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600">
                                    {{ $invoice->invoice_date->format('d/m/Y') }}
                                </span>
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $invoice->paymentStatusBadgeClass() }}">{{ $invoice->paymentStatusLabel() }}</span>
                            </div>
                        </div>

                        <div class="mt-3 flex items-end justify-between gap-3">
                            <div class="min-w-0 text-xs text-slate-500">
                                <p>{{ number_format($invoice->items_count, 0, ',', '.') }} barang</p>
                                @if ($invoice->delivery_note_no || $invoice->po_no || $invoice->pi_no)
                                    <p class="mt-0.5 truncate">
                                        @if ($invoice->delivery_note_no) SJ: {{ $invoice->delivery_note_no }} @endif
                                        @if ($invoice->delivery_note_no && ($invoice->po_no || $invoice->pi_no)) &middot; @endif
                                        @if ($invoice->po_no) PO: {{ $invoice->po_no }} @endif
                                        @if ($invoice->po_no && $invoice->pi_no) &middot; @endif
                                        @if ($invoice->pi_no) PI: {{ $invoice->pi_no }} @endif
                                    </p>
                                @endif
                            </div>
                            <div class="flex-shrink-0 text-right">
                                <p class="text-[11px] uppercase tracking-wide text-slate-400">Total</p>
                                <p class="text-base font-semibold tabular-nums text-slate-900">Rp {{ \App\Support\NumberInput::rupiah($invoice->total_amount) }}</p>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <a href="{{ route('invoices.show', $invoice) }}" class="inline-flex items-center justify-center rounded-xl bg-sky-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-sky-700">Lihat &amp; Cetak</a>
                            @if (auth()->user()->canAccessFeature('invoices.manage'))
                                <a href="{{ route('invoices.edit', $invoice) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                                <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" data-submit-guard data-confirm="Hapus invoice {{ $invoice->invoice_no }}? Data barang di dalam invoice juga akan dihapus." data-loading-text="Menghapus...">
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
                        <p class="text-sm font-medium text-slate-700">Belum ada invoice{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($search !== '')
                                Coba kata kunci lain atau <a href="{{ route('invoices.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                            @elseif (auth()->user()->canAccessFeature('invoices.manage'))
                                Klik <a href="{{ route('invoices.create') }}" class="font-semibold text-sky-700">Buat Invoice</a> untuk memulai.
                            @else
                                Hubungi superadmin untuk membuat invoice.
                            @endif
                        </p>
                    </div>
                @endforelse
            </div>

            {{-- Tabel invoice: tampilan desktop --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3 sm:px-6">No. Invoice</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Tanggal</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Customer</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Referensi</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Total</th>
                            <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($invoices as $invoice)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                    <a href="{{ route('invoices.show', $invoice) }}" class="font-mono text-xs font-semibold text-sky-700 transition hover:text-sky-800">{{ $invoice->invoice_no }}</a>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ number_format($invoice->items_count, 0, ',', '.') }} barang @if ($invoice->invoice_type !== \App\Models\Invoice::TYPE_FULL) &middot; {{ $invoice->typeLabel() }} @endif</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $invoice->invoice_date->format('d/m/Y') }}</td>
                                <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $invoice->customer_name }}</td>
                                <td class="px-5 py-3.5 text-xs text-slate-500 sm:px-6">
                                    @if ($invoice->delivery_note_no)
                                        <p>SJ: {{ $invoice->delivery_note_no }}</p>
                                    @endif
                                    @if ($invoice->po_no)
                                        <p>PO: {{ $invoice->po_no }}</p>
                                    @endif
                                    @if ($invoice->pi_no)
                                        <p>PI: {{ $invoice->pi_no }}</p>
                                    @endif
                                    @if (! $invoice->delivery_note_no && ! $invoice->po_no && ! $invoice->pi_no)
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">Rp {{ \App\Support\NumberInput::rupiah($invoice->total_amount) }}</td>
                                <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold {{ $invoice->paymentStatusBadgeClass() }}">{{ $invoice->paymentStatusLabel() }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('invoices.show', $invoice) }}" class="font-semibold text-sky-700 transition hover:text-sky-800">Lihat &amp; Cetak</a>
                                        @if (auth()->user()->canAccessFeature('invoices.manage'))
                                            <a href="{{ route('invoices.edit', $invoice) }}" class="font-semibold text-slate-600 transition hover:text-slate-800">Edit</a>
                                            <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" data-submit-guard data-confirm="Hapus invoice {{ $invoice->invoice_no }}? Data barang di dalam invoice juga akan dihapus." data-loading-text="Menghapus...">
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
                                <td colspan="7" class="px-6 py-12 text-center">
                                    <p class="text-sm font-medium text-slate-700">Belum ada invoice{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        @if ($search !== '')
                                            Coba kata kunci lain atau <a href="{{ route('invoices.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                                        @elseif (auth()->user()->canAccessFeature('invoices.manage'))
                                            Klik <a href="{{ route('invoices.create') }}" class="font-semibold text-sky-700">Buat Invoice</a> untuk memulai.
                                        @else
                                            Hubungi superadmin untuk membuat invoice.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($invoices->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
