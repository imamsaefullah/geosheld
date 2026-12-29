@php
    $piDocumentCount = $piDocumentCount ?? $proformaInvoices->total();
    $canManagePi = auth()->user()->canAccessFeature('invoices.manage');
@endphp

<div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Daftar Proforma Invoice (PI)</h2>
            <p class="mt-1 text-sm text-slate-500">Total {{ number_format($piDocumentCount, 0, ',', '.') }} dokumen PI ditemukan.</p>
        </div>
        <form method="GET" action="{{ route('invoices.index') }}" class="flex w-full gap-2 sm:w-auto" role="search">
            <input type="hidden" name="tab" value="pi">
            <div class="relative flex-1 sm:w-72">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari PI, customer, PO..."
                    aria-label="Cari PI"
                    class="block w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-violet-500 focus:outline-none focus:ring-4 focus:ring-violet-500/15"
                >
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Cari</button>
        </form>
    </div>

    {{-- Kartu PI: mobile & tablet --}}
    <div class="divide-y divide-slate-100 bg-white lg:hidden">
        @forelse ($proformaInvoices as $pi)
            @php
                $summary = $pi->documentSummary();
                $isPelunasan = $summary['key'] === 'pelunasan';
                $isSplitPi = $pi->isSplitBilling();
                $pelunasanChild = $pi->pelunasanDocument;
            @endphp
            <div class="p-4 sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a href="{{ $summary['url'] }}" class="block break-all font-mono text-xs font-semibold text-violet-700">{{ $pi->pi_no }}</a>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $pi->customer_name }}</p>
                        <span class="mt-1.5 inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isPelunasan ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">{{ $summary['label'] }}</span>
                    </div>
                    <span class="inline-flex flex-shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600">
                        {{ $pi->pi_date->format('d/m/Y') }}
                    </span>
                </div>

                <div class="mt-3 flex items-end justify-between gap-3">
                    <div class="min-w-0 text-xs text-slate-500">
                        <p>{{ number_format($pi->items_count, 0, ',', '.') }} barang &middot; {{ $pi->taxModeLabel() }}</p>
                        <p class="mt-0.5">Invoice: {{ $pi->invoices_count }} &middot; FK: {{ $pi->tax_invoices_count }}</p>
                        @if ($pelunasanChild && $isSplitPi)
                            <p class="mt-0.5">PI Pelunasan: <span class="font-mono font-semibold text-violet-700">{{ $pelunasanChild->pi_no }}</span></p>
                        @endif
                        <p class="mt-1">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $summary['status_badge_class'] }}">{{ $summary['status_label'] }}</span>
                            <span class="tabular-nums">Dibayar Rp {{ \App\Support\NumberInput::rupiah($summary['paid']) }} &middot; Sisa Rp {{ \App\Support\NumberInput::rupiah($summary['remaining']) }}</span>
                        </p>
                    </div>
                    <div class="flex-shrink-0 text-right">
                        <p class="text-[11px] uppercase tracking-wide text-slate-400">{{ $isPelunasan ? 'Pelunasan' : ($summary['key'] === 'full' ? 'Total' : 'DP') }}</p>
                        <p class="text-base font-semibold tabular-nums text-slate-900">Rp {{ \App\Support\NumberInput::rupiah($summary['total']) }}</p>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    @if ($isPelunasan)
                        <a href="{{ route('proforma-invoices.pelunasan', $pi) }}" class="inline-flex items-center justify-center rounded-xl bg-violet-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-violet-700">Cetak Pelunasan</a>
                    @else
                        <a href="{{ route('proforma-invoices.show', $pi) }}" class="inline-flex items-center justify-center rounded-xl bg-violet-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-violet-700">
                            {{ $summary['key'] === 'full' ? 'Lihat & Cetak' : 'Cetak PI DP' }}
                        </a>
                        @if ($canManagePi && $isSplitPi && ! $pelunasanChild)
                            <form method="POST" action="{{ route('proforma-invoices.pelunasan.store', $pi) }}" data-submit-guard data-loading-text="Membuat...">
                                @csrf
                                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-violet-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-violet-700" data-loading-text="Membuat...">
                                    Cetak PI Pelunasan
                                </button>
                            </form>
                        @elseif ($pelunasanChild)
                            <a href="{{ route('proforma-invoices.pelunasan', $pelunasanChild) }}" class="inline-flex items-center justify-center rounded-xl border border-violet-200 bg-white px-3.5 py-2 text-xs font-semibold text-violet-700 transition hover:bg-violet-50">PI Pelunasan</a>
                        @endif
                    @endif
                    @if ($canManagePi)
                        @if (! $pi->hasAnyDocuments())
                            <a href="{{ route('proforma-invoices.edit', $pi) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('proforma-invoices.destroy', $pi) }}" data-submit-guard data-confirm="Hapus PI {{ $pi->pi_no }}? Data barang di dalam PI juga akan dihapus." data-loading-text="Menghapus...">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                                    <span data-button-label>Hapus</span>
                                </button>
                            </form>
                        @elseif (! ($isSplitPi && $pelunasanChild))
                            <span class="inline-flex items-center rounded-xl bg-slate-100 px-3 py-2 text-xs font-medium text-slate-500">Sudah ada dokumen</span>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="px-5 py-10 text-center sm:px-6">
                <p class="text-sm font-medium text-slate-700">Belum ada PI{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if ($search !== '')
                        Coba kata kunci lain atau <a href="{{ route('invoices.index', ['tab' => 'pi']) }}" class="font-semibold text-violet-700">reset pencarian</a>.
                    @elseif ($canManagePi)
                        Klik <a href="{{ route('proforma-invoices.create') }}" class="font-semibold text-violet-700">Buat PI</a> untuk memulai.
                    @else
                        Hubungi superadmin untuk membuat PI.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    {{-- Tabel PI: desktop --}}
    <div class="hidden overflow-x-auto lg:block">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th scope="col" class="px-5 py-3 sm:px-6">No. PI</th>
                    <th scope="col" class="px-5 py-3 sm:px-6">Tanggal</th>
                    <th scope="col" class="px-5 py-3 sm:px-6">Customer</th>
                    <th scope="col" class="px-5 py-3 text-right sm:px-6">Total</th>
                    <th scope="col" class="px-5 py-3 sm:px-6">Status &amp; Dokumen</th>
                    <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($proformaInvoices as $pi)
                    @php
                        $summary = $pi->documentSummary();
                        $isPelunasan = $summary['key'] === 'pelunasan';
                        $isSplitPi = $pi->isSplitBilling();
                        $pelunasanChild = $pi->pelunasanDocument;
                    @endphp
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-5 py-3.5 sm:px-6">
                            <a href="{{ $summary['url'] }}" class="font-mono text-xs font-semibold text-violet-700 transition hover:text-violet-800">{{ $pi->pi_no }}</a>
                            <p class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isPelunasan ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">{{ $summary['label'] }}</span>
                                <span>{{ number_format($pi->items_count, 0, ',', '.') }} barang</span>
                            </p>
                            @if ($pelunasanChild && $isSplitPi)
                                <p class="mt-1 text-[11px] text-slate-400">Pelunasan: <a href="{{ route('proforma-invoices.pelunasan', $pelunasanChild) }}" class="font-mono font-semibold text-violet-700 hover:text-violet-800">{{ $pelunasanChild->pi_no }}</a></p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $pi->pi_date->format('d/m/Y') }}</td>
                        <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $pi->customer_name }}</td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">Rp {{ \App\Support\NumberInput::rupiah($summary['total']) }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-500 sm:px-6">
                            <p>Invoice: <span class="font-semibold text-slate-700">{{ $pi->invoices_count }}</span> &middot; FK: <span class="font-semibold text-slate-700">{{ $pi->tax_invoices_count }}</span></p>
                            <p class="mt-1">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $summary['status_badge_class'] }}">{{ $summary['status_label'] }}</span>
                            </p>
                            <p class="mt-1 tabular-nums">Dibayar Rp {{ \App\Support\NumberInput::rupiah($summary['paid']) }}</p>
                            <p class="tabular-nums">Sisa Rp {{ \App\Support\NumberInput::rupiah($summary['remaining']) }}</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                            <div class="inline-flex items-center gap-3">
                                @if ($isPelunasan)
                                    <a href="{{ route('proforma-invoices.pelunasan', $pi) }}" class="font-semibold text-violet-700 transition hover:text-violet-800">Cetak Pelunasan</a>
                                @else
                                    <a href="{{ route('proforma-invoices.show', $pi) }}" class="font-semibold text-violet-700 transition hover:text-violet-800">{{ $summary['key'] === 'full' ? 'Lihat & Cetak' : 'Cetak PI DP' }}</a>
                                    @if ($canManagePi && $isSplitPi && ! $pelunasanChild)
                                        <form method="POST" action="{{ route('proforma-invoices.pelunasan.store', $pi) }}" data-submit-guard data-loading-text="Membuat...">
                                            @csrf
                                            <button type="submit" class="font-semibold text-violet-700 transition hover:text-violet-800" data-loading-text="Membuat...">
                                                Cetak PI Pelunasan
                                            </button>
                                        </form>
                                    @endif
                                @endif
                                @if ($canManagePi && ! $pi->hasAnyDocuments())
                                    <a href="{{ route('proforma-invoices.edit', $pi) }}" class="font-semibold text-slate-600 transition hover:text-slate-800">Edit</a>
                                    <form method="POST" action="{{ route('proforma-invoices.destroy', $pi) }}" data-submit-guard data-confirm="Hapus PI {{ $pi->pi_no }}? Data barang di dalam PI juga akan dihapus." data-loading-text="Menghapus...">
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
                        <td colspan="6" class="px-6 py-12 text-center">
                            <p class="text-sm font-medium text-slate-700">Belum ada PI{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                            <p class="mt-1 text-xs text-slate-500">
                                @if ($search !== '')
                                    Coba kata kunci lain atau <a href="{{ route('invoices.index', ['tab' => 'pi']) }}" class="font-semibold text-violet-700">reset pencarian</a>.
                                @elseif ($canManagePi)
                                    Klik <a href="{{ route('proforma-invoices.create') }}" class="font-semibold text-violet-700">Buat PI</a> untuk memulai.
                                @else
                                    Hubungi superadmin untuk membuat PI.
                                @endif
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($proformaInvoices->hasPages())
        <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
            {{ $proformaInvoices->links() }}
        </div>
    @endif
</div>
