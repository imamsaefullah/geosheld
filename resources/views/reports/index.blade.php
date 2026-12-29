@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    @php
        use App\Support\NumberInput;
    @endphp

    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-emerald-600">Pusat Laporan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Laporan &amp; Tarik Data</h1>
            <p class="mt-1.5 max-w-3xl text-sm text-slate-500">Pilih laporan yang ingin dibuka, atur filter periode atau status, lalu unduh datanya dalam format CSV untuk diolah di Excel. Seluruh laporan hanya membaca data dan tidak mengubah stok maupun transaksi.</p>
        </div>
        <div class="flex flex-shrink-0 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 shadow-sm">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            {{ now()->locale('id')->translatedFormat('d F Y') }}
        </div>
    </div>

    @if ($access['stock'] || $access['movements'])
        <section class="mb-8" aria-labelledby="laporan-persediaan-title">
            <div class="mb-3 flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                        <path d="m3 8 9 5 9-5M12 13v8" />
                    </svg>
                </span>
                <h2 id="laporan-persediaan-title" class="text-sm font-semibold uppercase tracking-wider text-slate-600">Stok &amp; Persediaan</h2>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                @if ($access['stock'])
                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                                        <path d="m3 8 9 5 9-5M12 13v8" />
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900">Laporan Stok Barang</h3>
                                    <p class="mt-1 text-sm text-slate-500">Stok saat ini per barang, batas minimum, status menipis/habis, dan total barang masuk/keluar pada periode terpilih.</p>
                                </div>
                            </div>
                            <span class="hidden flex-shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 sm:inline-flex">Persediaan</span>
                        </div>

                        <div class="mt-5 rounded-2xl bg-slate-50 px-4 py-3.5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Ringkasan Saat Ini</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums text-slate-900">{{ number_format($overview['stock']['total_items'], 0, ',', '.') }} SKU <span class="text-sm font-medium text-slate-500">&middot; {{ NumberInput::format($overview['stock']['total_stock'], 0) }} unit stok</span></p>
                            <p class="mt-1 text-xs text-slate-500">
                                <span class="font-semibold text-amber-700">{{ number_format($overview['stock']['low_stock'], 0, ',', '.') }} menipis</span>
                                &middot;
                                <span class="font-semibold text-rose-700">{{ number_format($overview['stock']['out_of_stock'], 0, ',', '.') }} habis</span>
                                @if ($access['movements'])
                                    &middot; Mutasi bulan ini: <span class="font-semibold text-emerald-700">+{{ NumberInput::format($overview['stock']['movement_in'], 0) }}</span> / <span class="font-semibold text-rose-700">−{{ NumberInput::format($overview['stock']['movement_out'], 0) }}</span> unit
                                @endif
                            </p>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center gap-2">
                            <a href="{{ route('reports.stock') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-emerald-600 whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 sm:flex-none">
                                Buka Laporan
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                            </a>
                            <a href="{{ route('reports.stock.export') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 sm:flex-none">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                                </svg>
                                Export CSV
                            </a>
                        </div>
                    </article>
                @endif

                @if ($access['movements'])
                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-sky-200 hover:shadow-md sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sky-600">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M7 7h11l-3-3m3 3-3 3M17 17H6l3 3m-3-3 3-3" />
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900">Laporan Mutasi Stok</h3>
                                    <p class="mt-1 text-sm text-slate-500">Rincian seluruh barang masuk dan keluar aktif berdasarkan tanggal, barang, jenis, sumber (produksi/manual), dan referensi.</p>
                                </div>
                            </div>
                            <span class="hidden flex-shrink-0 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-700 sm:inline-flex">Mutasi</span>
                        </div>

                        <div class="mt-5 rounded-2xl bg-slate-50 px-4 py-3.5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Mutasi Bulan Ini</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums text-slate-900">{{ number_format($overview['movements']['month_count'], 0, ',', '.') }} transaksi</p>
                            <p class="mt-1 text-xs text-slate-500">
                                Masuk <span class="font-semibold text-emerald-700">{{ NumberInput::format($overview['movements']['month_in'], 0) }} unit</span>
                                &middot;
                                Keluar <span class="font-semibold text-rose-700">{{ NumberInput::format($overview['movements']['month_out'], 0) }} unit</span>
                                &middot;
                                Selisih <span class="font-semibold text-slate-700">{{ NumberInput::format($overview['movements']['month_in'] - $overview['movements']['month_out'], 0) }} unit</span>
                            </p>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center gap-2">
                            <a href="{{ route('reports.movements') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-sky-600 whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 sm:flex-none">
                                Buka Laporan
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                            </a>
                            <a href="{{ route('reports.movements.export') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-slate-700 transition hover:border-sky-300 hover:bg-sky-50 hover:text-sky-800 sm:flex-none">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                                </svg>
                                Export CSV
                            </a>
                        </div>
                    </article>
                @endif
            </div>
        </section>
    @endif

    @if ($access['invoices'] || $access['finance'])
        <section aria-labelledby="laporan-keuangan-title">
            <div class="mb-3 flex items-center gap-2">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" />
                    </svg>
                </span>
                <h2 id="laporan-keuangan-title" class="text-sm font-semibold uppercase tracking-wider text-slate-600">Keuangan &amp; Penjualan</h2>
            </div>

            <div class="grid gap-4 lg:grid-cols-2">
                @if ($access['invoices'])
                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M7 3h7l4 4v14H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                                        <path d="M14 3v4h4M9 12h6M9 16h4" />
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900">Laporan Invoice &amp; PI</h3>
                                    <p class="mt-1 text-sm text-slate-500">Daftar seluruh Invoice dan Proforma Invoice beserta nilai, pembayaran, sisa tagihan, dan statusnya. Bisa difilter per jenis dokumen dan periode.</p>
                                </div>
                            </div>
                            <span class="hidden flex-shrink-0 rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 sm:inline-flex">Penjualan</span>
                        </div>

                        <div class="mt-5 rounded-2xl bg-slate-50 px-4 py-3.5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Ringkasan Dokumen</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums text-slate-900">{{ number_format($overview['invoices']['invoice_count'], 0, ',', '.') }} Invoice <span class="text-sm font-medium text-slate-500">&middot; {{ number_format($overview['invoices']['pi_count'], 0, ',', '.') }} PI</span></p>
                            <p class="mt-1 text-xs text-slate-500">
                                Nilai Invoice <span class="font-semibold text-slate-700">Rp {{ NumberInput::rupiah($overview['invoices']['invoice_total']) }}</span>
                                &middot;
                                Nilai PI <span class="font-semibold text-slate-700">Rp {{ NumberInput::rupiah($overview['invoices']['pi_total']) }}</span>
                            </p>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center gap-2">
                            <a href="{{ route('reports.invoices') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-indigo-600 whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-700 sm:flex-none">
                                Buka Laporan
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                            </a>
                            <a href="{{ route('reports.invoices.export') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-800 sm:flex-none">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                                </svg>
                                Export CSV
                            </a>
                        </div>
                    </article>
                @endif

                @if ($access['finance'])
                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-amber-200 hover:shadow-md sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 9v4M12 17h.01M10.3 4.6 3.2 17a2 2 0 0 0 1.7 3h14.2a2 2 0 0 0 1.7-3L13.7 4.6a2 2 0 0 0-3.4 0Z" />
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900">Laporan Piutang &amp; Outstanding</h3>
                                    <p class="mt-1 text-sm text-slate-500">Sisa tagihan Invoice yang belum lunas dan nilai PI yang belum ditagihkan, lengkap dengan umur piutang dan rekap per customer.</p>
                                </div>
                            </div>
                            <span class="hidden flex-shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700 sm:inline-flex">Piutang</span>
                        </div>

                        <div class="mt-5 rounded-2xl bg-slate-50 px-4 py-3.5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Outstanding</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums text-amber-900">Rp {{ NumberInput::rupiah($overview['finance']['receivables']['total_outstanding']) }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ number_format($overview['finance']['receivables']['customer_count'], 0, ',', '.') }} customer
                                &middot;
                                Invoice belum lunas Rp {{ NumberInput::rupiah($overview['finance']['receivables']['invoice_outstanding']) }}
                                &middot;
                                PI belum ditagihkan Rp {{ NumberInput::rupiah($overview['finance']['receivables']['pi_outstanding']) }}
                            </p>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center gap-2">
                            <a href="{{ route('reports.receivables') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-amber-500 whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-white shadow-sm shadow-amber-500/20 transition hover:bg-amber-600 sm:flex-none">
                                Buka Laporan
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                            </a>
                            <a href="{{ route('reports.receivables.export') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-slate-700 transition hover:border-amber-300 hover:bg-amber-50 hover:text-amber-800 sm:flex-none">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                                </svg>
                                Export CSV
                            </a>
                        </div>
                    </article>

                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-emerald-200 hover:shadow-md sm:p-6">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="2" y="6" width="20" height="12" rx="2" />
                                        <circle cx="12" cy="12" r="2.5" />
                                        <path d="M6 12h.01M18 12h.01" />
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900">Laporan Pembayaran Customer</h3>
                                    <p class="mt-1 text-sm text-slate-500">Rekap penerimaan pembayaran per periode, bank, metode, dan status alokasi ke Invoice/PI, termasuk kredit customer yang belum dialokasikan.</p>
                                </div>
                            </div>
                            <span class="hidden flex-shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 sm:inline-flex">Penerimaan</span>
                        </div>

                        <div class="mt-5 rounded-2xl bg-slate-50 px-4 py-3.5">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Penerimaan Bulan Ini</p>
                            <p class="mt-1 text-xl font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($overview['finance']['payments']['month_total']) }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ number_format($overview['finance']['payments']['month_count'], 0, ',', '.') }} transaksi
                                &middot;
                                Belum dialokasikan Rp {{ NumberInput::rupiah($overview['finance']['payments']['month_unallocated']) }}
                            </p>
                        </div>

                        <div class="mt-5 flex flex-wrap items-center gap-2">
                            <a href="{{ route('reports.payments') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-emerald-600 whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 sm:flex-none">
                                Buka Laporan
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 12h14M13 6l6 6-6 6" />
                                </svg>
                            </a>
                            <a href="{{ route('reports.payments.export') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800 sm:flex-none">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                                </svg>
                                Export CSV
                            </a>
                        </div>
                    </article>

                    <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-teal-200 hover:shadow-md sm:p-6 lg:col-span-2">
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                            <div class="flex items-start gap-3">
                                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-2xl bg-teal-50 text-teal-600">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1" />
                                        <path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H5a2 2 0 0 1-2-2Z" />
                                        <path d="M16.5 13.5h.01" />
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-base font-semibold text-slate-900">Laporan Buku Kas</h3>
                                    <p class="mt-1 text-sm text-slate-500">Kas masuk dan kas keluar operasional dengan saldo berjalan, rekap per kategori dan metode pembayaran, serta saldo awal/akhir periode.</p>
                                    <p class="mt-2 text-xs text-slate-500">
                                        Saldo kas saat ini: <span class="font-semibold tabular-nums text-teal-800">Rp {{ NumberInput::rupiah($overview['finance']['cash']['current_balance']) }}</span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-shrink-0 flex-wrap items-center gap-2 lg:justify-end">
                                <a href="{{ route('reports.cash') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full bg-teal-600 whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-white shadow-sm shadow-teal-600/20 transition hover:bg-teal-700 sm:flex-none">
                                    Buka Laporan
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M5 12h14M13 6l6 6-6 6" />
                                    </svg>
                                </a>
                                <a href="{{ route('reports.cash.export') }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white whitespace-nowrap px-3 py-2.5 text-xs font-semibold sm:px-4 sm:text-sm text-slate-700 transition hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800 sm:flex-none">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                                    </svg>
                                    Export CSV
                                </a>
                            </div>
                        </div>
                    </article>
                @endif
            </div>
        </section>
    @endif

    <div class="mt-8 flex items-start gap-3 rounded-2xl border border-slate-200 bg-white/70 px-4 py-3.5 text-xs leading-relaxed text-slate-500">
        <svg class="mt-0.5 h-4 w-4 flex-shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5M12 8h.01" />
        </svg>
        <p>Semua file CSV memakai pemisah koma dan encoding UTF-8 sehingga dapat langsung dibuka di Excel. Tombol <strong class="font-semibold text-slate-700">Export CSV</strong> di halaman ini mengunduh seluruh data tanpa filter; gunakan tombol export di dalam halaman laporan untuk mengunduh data sesuai filter yang dipilih.</p>
    </div>
@endsection
