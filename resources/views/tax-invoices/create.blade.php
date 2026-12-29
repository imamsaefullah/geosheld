@extends('layouts.app')

@section('title', 'Terbitkan Faktur Pajak')

@section('content')
    @php
        use App\Support\NumberInput;
        $inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-violet-500 focus:outline-none focus:ring-4 focus:ring-violet-500/15';
    @endphp

    <div class="mx-auto max-w-3xl">
        <div class="mb-6">
            <a href="{{ route('proforma-invoices.show', $proformaInvoice) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-violet-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke PI
            </a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Terbitkan Faktur Pajak</h1>
            <p class="mt-1.5 text-sm text-slate-500">Catat nomor Faktur Pajak dari e-Faktur untuk PI {{ $proformaInvoice->pi_no }}.</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="rounded-xl border border-violet-200 bg-violet-50/70 p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-violet-700">{{ $label }}</p>
                        <p class="mt-1 text-base font-semibold text-slate-900">{{ $proformaInvoice->customer_name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            No. PI: <span class="font-mono font-semibold text-slate-700">{{ $proformaInvoice->pi_no }}</span>
                            &middot; DP {{ $proformaInvoice->dpPercentLabel() }}
                            &middot; {{ $proformaInvoice->taxModeLabel() }}
                        </p>
                    </div>
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-violet-700 shadow-sm">{{ NumberInput::format($allocation['percent'], 2) }}%</span>
                </div>

                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                    <div class="rounded-xl bg-white px-3.5 py-3 shadow-sm">
                        <dt class="text-xs text-slate-500">DPP PPN</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($allocation['dpp_amount']) }}</dd>
                    </div>
                    <div class="rounded-xl bg-white px-3.5 py-3 shadow-sm">
                        <dt class="text-xs text-slate-500">{{ $proformaInvoice->ppnLabel() }}</dt>
                        <dd class="mt-1 font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($allocation['ppn_amount']) }}</dd>
                    </div>
                    <div class="rounded-xl bg-white px-3.5 py-3 shadow-sm">
                        <dt class="text-xs text-slate-500">Total Faktur Pajak</dt>
                        <dd class="mt-1 font-bold tabular-nums text-violet-700">Rp {{ NumberInput::rupiah($allocation['total_amount']) }}</dd>
                    </div>
                </dl>

                <p class="mt-3 text-xs leading-relaxed text-violet-800">
                    @if ($proformaInvoice->hasInvoiceType($type))
                        Invoice terkait sudah ada dan akan otomatis tertaut pada Faktur Pajak ini.
                    @else
                        Faktur Pajak dapat diterbitkan meskipun Invoice untuk tahap ini belum dibuat.
                    @endif
                </p>
            </div>

            <form method="POST" action="{{ route('tax-invoices.store') }}" class="mt-6 space-y-5" data-submit-guard data-loading-text="Menyimpan...">
                @csrf
                <input type="hidden" name="proforma_invoice_id" value="{{ $proformaInvoice->id }}">
                <input type="hidden" name="type" value="{{ $type }}">

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs text-rose-700" role="alert">
                        <p class="font-semibold">Periksa kembali data berikut:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="tax_invoice_no" class="mb-1.5 block text-sm font-medium text-slate-800">Nomor Faktur Pajak <span class="text-rose-500">*</span></label>
                        <input id="tax_invoice_no" name="tax_invoice_no" type="text" value="{{ old('tax_invoice_no') }}" required placeholder="Contoh: 010.000-26.00000001" autocomplete="off" class="{{ $inputClass }} font-mono tabular-nums @error('tax_invoice_no') border-rose-400 @enderror">
                        <p class="mt-1.5 text-xs text-slate-500">Salin nomor Faktur Pajak dari e-Faktur. Nomor tidak boleh duplikat.</p>
                        @error('tax_invoice_no')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="tax_invoice_date" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Faktur Pajak <span class="text-rose-500">*</span></label>
                        <input id="tax_invoice_date" name="tax_invoice_date" type="date" value="{{ old('tax_invoice_date', now()->toDateString()) }}" required class="{{ $inputClass }} tabular-nums @error('tax_invoice_date') border-rose-400 @enderror">
                        @error('tax_invoice_date')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="customer_npwp" class="mb-1.5 block text-sm font-medium text-slate-800">NPWP Customer</label>
                        <input id="customer_npwp" name="customer_npwp" type="text" value="{{ old('customer_npwp', $proformaInvoice->customer_npwp) }}" placeholder="50.616.812.9-451.000" class="{{ $inputClass }} font-mono tabular-nums @error('customer_npwp') border-rose-400 @enderror">
                        <p class="mt-1.5 text-xs text-slate-500">Kosongkan untuk memakai NPWP dari PI.</p>
                        @error('customer_npwp')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-800">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                        <textarea id="notes" name="notes" rows="2" placeholder="Catatan tambahan" class="{{ $inputClass }} @error('notes') border-rose-400 @enderror">{{ old('notes') }}</textarea>
                        @error('notes')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ route('proforma-invoices.show', $proformaInvoice) }}" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 sm:py-2.5">Batal</a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-violet-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-violet-600/20 transition hover:bg-violet-700 sm:py-2.5" data-loading-text="Menyimpan...">
                        <span data-button-label>Simpan Faktur Pajak</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
