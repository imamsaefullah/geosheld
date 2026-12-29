@php
    $activeTab = $activeTab ?? 'invoice';
    $invoiceCount = $invoiceCount ?? 0;
    $piCount = $piCount ?? 0;
    $poCount = $poCount ?? 0;
@endphp

<div class="mb-5 grid gap-3 sm:grid-cols-3" role="tablist" aria-label="Jenis dokumen penjualan">
    <a
        href="{{ route('invoices.index') }}"
        role="tab"
        aria-selected="{{ $activeTab === 'invoice' ? 'true' : 'false' }}"
        class="group flex items-start gap-3 rounded-2xl border p-4 shadow-sm transition {{ $activeTab === 'invoice' ? 'border-sky-300 bg-sky-50 ring-2 ring-sky-500/15' : 'border-slate-200 bg-white hover:border-sky-200 hover:bg-sky-50/50' }}"
    >
        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl {{ $activeTab === 'invoice' ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-sky-100 group-hover:text-sky-700' }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M7 3h7l4 4v14H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                <path d="M14 3v4h4M9 12h6M9 16h4" />
            </svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="flex items-center justify-between gap-2">
                <span class="text-sm font-semibold text-slate-900">Invoice</span>
                <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600 shadow-sm">{{ number_format($invoiceCount, 0, ',', '.') }}</span>
            </span>
            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">Invoice penjualan resmi: penuh, DP, atau pelunasan.</span>
        </span>
    </a>

    <a
        href="{{ route('invoices.index', ['tab' => 'pi']) }}"
        role="tab"
        aria-selected="{{ $activeTab === 'pi' ? 'true' : 'false' }}"
        class="group flex items-start gap-3 rounded-2xl border p-4 shadow-sm transition {{ $activeTab === 'pi' ? 'border-violet-300 bg-violet-50 ring-2 ring-violet-500/15' : 'border-slate-200 bg-white hover:border-violet-200 hover:bg-violet-50/50' }}"
    >
        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl {{ $activeTab === 'pi' ? 'bg-violet-600 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-violet-100 group-hover:text-violet-700' }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M4 5h16v14H4zM8 9h8M8 13h8M8 17h4" />
            </svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="flex items-center justify-between gap-2">
                <span class="text-sm font-semibold text-slate-900">PI (Proforma Invoice)</span>
                <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600 shadow-sm">{{ number_format($piCount, 0, ',', '.') }}</span>
            </span>
            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">Induk transaksi &amp; rujukan Invoice DP/Pelunasan serta Faktur Pajak.</span>
        </span>
    </a>

    <a
        href="{{ route('invoices.index', ['tab' => 'po']) }}"
        role="tab"
        aria-selected="{{ $activeTab === 'po' ? 'true' : 'false' }}"
        class="group flex items-start gap-3 rounded-2xl border p-4 shadow-sm transition {{ $activeTab === 'po' ? 'border-emerald-300 bg-emerald-50 ring-2 ring-emerald-500/15' : 'border-slate-200 bg-white hover:border-emerald-200 hover:bg-emerald-50/50' }}"
    >
        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl {{ $activeTab === 'po' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500 group-hover:bg-emerald-100 group-hover:text-emerald-700' }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 3h9l3 3v15H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                <path d="M15 3v4h4M8 11h7M8 15h7M8 19h4" />
            </svg>
        </span>
        <span class="min-w-0 flex-1">
            <span class="flex items-center justify-between gap-2">
                <span class="text-sm font-semibold text-slate-900">Rekap PO Masuk</span>
                <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold tabular-nums text-slate-600 shadow-sm">{{ number_format($poCount, 0, ',', '.') }}</span>
            </span>
            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">Rekapan Purchase Order (PO) yang masuk dari customer sebagai rujukan PI atau Invoice.</span>
        </span>
    </a>
</div>
