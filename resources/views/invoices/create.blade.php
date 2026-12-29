@extends('layouts.app')

@section('title', 'Buat Invoice')

@section('content')
    <div class="mx-auto max-w-5xl">
        <div class="mb-6">
            <a href="{{ route('invoices.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-sky-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Invoice
            </a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Buat Invoice</h1>
            <p class="mt-1.5 text-sm text-slate-500">Isi data customer, barang, dan pajak. Setelah disimpan Anda langsung dapat mencetak invoice.</p>
        </div>

        {{-- Ambil referensi dari mutasi barang keluar yang belum ditagih --}}
        <div id="referensi" class="mb-6 rounded-2xl border border-sky-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h10" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Ambil dari Referensi Surat Jalan</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Pilih nomor referensi barang keluar yang belum ditagih. Customer, tanggal, no. surat jalan, dan barang akan terisi otomatis.</p>
                </div>
            </div>

            @if ($availableMovements->isEmpty())
                <p class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm text-slate-500">
                    Belum ada referensi pengiriman aktif yang belum ditagih. Catat barang keluar di menu Riwayat Mutasi terlebih dahulu, atau isi invoice manual di bawah.
                </p>
            @else
                <form method="GET" action="{{ route('invoices.create') }}#referensi" class="mt-4 flex flex-col gap-2.5 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label for="reference" class="mb-1.5 block text-sm font-medium text-slate-800">Referensi Surat Jalan</label>
                        <select
                            id="reference"
                            name="reference"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                        >
                            <option value="">— Pilih referensi —</option>
                            @foreach ($availableMovements as $movement)
                                <option value="{{ $movement->reference_no }}" @selected(request('reference') === $movement->reference_no)>
                                    {{ $movement->reference_no }} — {{ $movement->moved_at->format('d/m/Y') }} — {{ $movement->customer?->name ?? 'Tanpa customer' }} — {{ $movement->item?->name ?? 'Barang' }} ({{ $movement->quantity }} {{ $movement->item?->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                        Gunakan Referensi
                    </button>
                </form>
            @endif

            @if ($referenceError)
                <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm font-medium text-rose-700">{{ $referenceError }}</p>
            @endif

            @if ($sourceMovement && ! $referenceError)
                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm text-emerald-800">
                    <p class="font-semibold">Referensi {{ $sourceMovement->reference_no }} dipilih.</p>
                    <p class="mt-1 text-xs leading-relaxed text-emerald-700">
                        Data customer, tanggal, no. surat jalan, dan barang sudah diisi otomatis di bawah. Stok barang sudah berkurang saat pengiriman dicatat, jadi menyimpan invoice tidak akan mengurangi stok lagi.
                    </p>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @if (! empty($piError))
                <p class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $piError }}</p>
            @endif

            @include('invoices._form', ['customers' => $customers, 'nextInvoiceNo' => $nextInvoiceNo, 'prefill' => $prefill, 'proformaInvoice' => $proformaInvoice ?? null, 'piInvoiceType' => $piInvoiceType ?? null])
        </div>
    </div>
@endsection
