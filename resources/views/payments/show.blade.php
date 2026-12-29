@extends('layouts.app')

@section('title', 'Pembayaran ' . $payment->payment_no)

@section('content')
    @php
        use App\Support\NumberInput;

        $allocated = $payment->allocatedAmount();
        $canManage = auth()->user()->canAccessFeature('payments.manage');
        $badgeClass = $payment->isFullyAllocated()
            ? 'bg-emerald-50 text-emerald-700'
            : ($allocated > 0.004 ? 'bg-sky-50 text-sky-700' : 'bg-amber-50 text-amber-700');
        $invoiceTargets = $targets['invoices'] ?? [];
        $piTargets = $targets['proforma_invoices'] ?? [];
        $selectedTarget = (string) old('target', '');
        $oldAmount = old('amount', $remaining);
        $oldAmountNormalized = NumberInput::normalize($oldAmount);
        $oldAmountDisplay = is_numeric($oldAmountNormalized) ? NumberInput::format($oldAmountNormalized, 2) : '';
    @endphp

    <div class="mx-auto max-w-5xl">
        <div class="mb-5">
            <a href="{{ route('payments.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-emerald-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Pembayaran &amp; Laporan
            </a>
        </div>

        <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div class="min-w-0">
                <span class="text-xs font-semibold uppercase tracking-widest text-emerald-600">Pembayaran</span>
                <h1 class="mt-1 break-all font-mono text-xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ $payment->payment_no }}</h1>
                <p class="mt-1.5 text-sm text-slate-500">{{ $payment->customer_name }} &middot; {{ $payment->payment_date->format('d/m/Y') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($canManage)
                    <a href="{{ route('payments.edit', $payment) }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:border-slate-400 hover:bg-slate-50">
                        Edit Pembayaran
                    </a>
                    <form method="POST" action="{{ route('payments.destroy', $payment) }}" data-submit-guard data-confirm="Hapus pembayaran {{ $payment->payment_no }}? Alokasi ke Invoice/PI akan dilepas dan status dokumen dihitung ulang." data-loading-text="Menghapus...">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full border border-rose-200 bg-white px-4 py-2.5 text-sm font-semibold text-rose-600 shadow-sm transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                            <span data-button-label>Hapus</span>
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if (session('error'))
            <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <div class="mb-5 grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jumlah Pembayaran</p>
                <p class="mt-1.5 text-xl font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($payment->amount) }}</p>
                <p class="mt-0.5 text-xs text-slate-500">{{ $payment->methodLabel() }} &middot; {{ $payment->bankLabel() }}</p>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Sudah Dialokasikan</p>
                <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-800">Rp {{ NumberInput::rupiah($allocated) }}</p>
                <p class="mt-0.5 text-xs text-emerald-700">{{ $payment->allocations->count() }} alokasi dokumen</p>
            </div>
            <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Belum Dialokasikan</p>
                <p class="mt-1.5 text-xl font-semibold tabular-nums text-amber-800">Rp {{ NumberInput::rupiah($remaining) }}</p>
                <p class="mt-0.5 text-xs text-amber-700">{{ $payment->allocationStatusLabel() }}</p>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-5">
            <div class="space-y-5 lg:col-span-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">Detail Pembayaran</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">Tanggal</dt>
                            <dd class="text-right font-medium tabular-nums text-slate-900">{{ $payment->payment_date->format('d/m/Y') }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">Customer</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $payment->customer_name }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">Metode</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $payment->methodLabel() }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">Bank Sumber Mutasi</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $payment->bankLabel() }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">No. Referensi</dt>
                            <dd class="text-right font-mono text-xs font-medium text-slate-900">{{ $payment->reference_no ?: '—' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="text-slate-500">Dicatat oleh</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $payment->creator?->name ?? 'Sistem' }}</dd>
                        </div>
                        <div class="border-t border-slate-100 pt-3">
                            <dt class="text-slate-500">Catatan</dt>
                            <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $payment->note ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="space-y-5 lg:col-span-3">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-5">
                        <h2 class="text-base font-semibold text-slate-900">Alokasi ke Invoice / PI</h2>
                        <p class="mt-1 text-sm text-slate-500">Status pembayaran Invoice/PI dihitung otomatis dari total alokasi yang tercatat di sini.</p>
                    </div>

                    @if ($payment->allocations->isEmpty())
                        <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada alokasi. Pembayaran ini tersimpan sebagai kredit customer{{ $remaining > 0.004 ? ' sebesar Rp ' . NumberInput::rupiah($remaining) : '' }}.</p>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach ($payment->allocations as $allocation)
                                <div class="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-center sm:px-5">
                                    <div class="min-w-0">
                                        @if ($allocation->invoice)
                                            <a href="{{ route('invoices.show', $allocation->invoice) }}" class="font-mono text-xs font-semibold text-sky-700 hover:text-sky-800">Invoice {{ $allocation->invoice->invoice_no }}</a>
                                            <p class="mt-1 text-xs text-slate-500">{{ $allocation->invoice->customer_name }} &middot; {{ $allocation->invoice->typeLabel() }} &middot; Total Rp {{ NumberInput::rupiah($allocation->invoice->total_amount) }}</p>
                                        @elseif ($allocation->proformaInvoice)
                                            <a href="{{ route('proforma-invoices.show', $allocation->proformaInvoice) }}" class="font-mono text-xs font-semibold text-violet-700 hover:text-violet-800">PI {{ $allocation->proformaInvoice->pi_no }}</a>
                                            <p class="mt-1 text-xs text-slate-500">{{ $allocation->proformaInvoice->customer_name }} &middot; Total Rp {{ NumberInput::rupiah($allocation->proformaInvoice->total_amount) }}</p>
                                        @else
                                            <span class="text-sm text-slate-400">Dokumen terhapus</span>
                                        @endif
                                    </div>
                                    <div class="flex flex-shrink-0 items-center gap-3">
                                        <span class="font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($allocation->amount) }}</span>
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('payments.allocations.destroy', [$payment, $allocation]) }}" data-submit-guard data-confirm="Lepas alokasi ke {{ $allocation->targetLabel() }}? Status pembayaran dokumen akan dihitung ulang." data-loading-text="Melepas...">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Melepas...">
                                                    <span data-button-label>Lepas</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($canManage && $remaining > 0.004 && (count($invoiceTargets) > 0 || count($piTargets) > 0))
                    <div class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                        <h2 class="text-base font-semibold text-slate-900">Alokasikan Sisa Pembayaran</h2>
                        <p class="mt-1 text-sm text-slate-500">Sisa kredit Rp {{ NumberInput::rupiah($remaining) }} dapat dialokasikan sebagian atau penuh ke Invoice/PI yang masih memiliki sisa tagihan.</p>

                        @if ($errors->has('target') || $errors->has('amount'))
                            <div class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                                {{ $errors->first('target') ?: $errors->first('amount') }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('payments.allocations.store', $payment) }}" class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_11rem_auto] sm:items-end" data-submit-guard data-loading-text="Mengalokasikan...">
                            @csrf
                            <div class="min-w-0">
                                <label for="allocation_target" class="mb-1.5 block text-sm font-medium text-slate-800">Invoice / PI Tujuan</label>
                                <select id="allocation_target" name="target" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                                    <option value="">— Pilih dokumen —</option>
                                    @if (count($invoiceTargets) > 0)
                                        <optgroup label="Invoice">
                                            @foreach ($invoiceTargets as $target)
                                                <option value="{{ $target['key'] }}" @selected($selectedTarget === $target['key'])>{{ $target['label'] }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                    @if (count($piTargets) > 0)
                                        <optgroup label="Proforma Invoice (PI)">
                                            @foreach ($piTargets as $target)
                                                <option value="{{ $target['key'] }}" @selected($selectedTarget === $target['key'])>{{ $target['label'] }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label for="allocation_amount" class="mb-1.5 block text-sm font-medium text-slate-800">Nominal</label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">Rp</span>
                                    <input
                                        id="allocation_amount"
                                        name="amount"
                                        type="text"
                                        inputmode="decimal"
                                        value="{{ $oldAmountDisplay }}"
                                        required
                                        autocomplete="off"
                                        class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15"
                                    >
                                </div>
                            </div>
                            <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700" data-loading-text="Mengalokasikan...">
                                <span data-button-label>Alokasikan</span>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
