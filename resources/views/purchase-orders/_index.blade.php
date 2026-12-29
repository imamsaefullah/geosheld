<div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Daftar Rekap PO Masuk</h2>
            <p class="mt-1 text-sm text-slate-500">Total {{ $purchaseOrders->total() }} PO masuk ditemukan.</p>
        </div>
        <form method="GET" action="{{ route('invoices.index') }}" class="flex w-full gap-2 sm:w-auto" role="search">
            <input type="hidden" name="tab" value="po">
            <div class="relative flex-1 sm:w-72">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari PO masuk, customer, NPWP..."
                    aria-label="Cari PO masuk"
                    class="block w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15"
                >
            </div>
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Cari</button>
        </form>
    </div>

    {{-- Kartu PO: mobile & tablet --}}
    <div class="divide-y divide-slate-100 bg-white lg:hidden">
        @forelse ($purchaseOrders as $po)
            <div class="p-4 sm:p-5">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="break-all font-mono text-xs font-semibold text-emerald-700">{{ $po->po_no }}</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">{{ $po->customer_name }}</p>
                    </div>
                    <span class="inline-flex flex-shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600">
                        {{ $po->po_date->format('d/m/Y') }}
                    </span>
                </div>

                <div class="mt-3 flex items-end justify-between gap-3">
                    <div class="min-w-0 text-xs text-slate-500">
                        <p>{{ number_format($po->items_count, 0, ',', '.') }} barang</p>
                        <p class="mt-0.5">PI: {{ $po->proforma_invoices_count }} &middot; Invoice: {{ $po->invoices_count }}</p>
                    </div>
                    <div class="flex-shrink-0 text-right">
                        <p class="text-[11px] uppercase tracking-wide text-slate-400">Total</p>
                        <p class="text-base font-semibold tabular-nums text-slate-900">Rp {{ \App\Support\NumberInput::rupiah($po->total_amount) }}</p>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2">
                    <a href="{{ route('purchase-orders.show', $po) }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">Lihat &amp; Cetak</a>
                    @if (auth()->user()->canAccessFeature('invoices.manage'))
                        @if (! $po->hasLinkedDocuments())
                            <a href="{{ route('purchase-orders.edit', $po) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('purchase-orders.destroy', $po) }}" data-submit-guard data-confirm="Hapus PO masuk {{ $po->po_no }}? Data barang di dalam PO juga akan dihapus." data-loading-text="Menghapus...">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                                    <span data-button-label>Hapus</span>
                                </button>
                            </form>
                        @else
                            <span class="inline-flex items-center rounded-xl bg-slate-100 px-3 py-2 text-xs font-medium text-slate-500">Sudah ada dokumen</span>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="px-5 py-10 text-center sm:px-6">
                <p class="text-sm font-medium text-slate-700">Belum ada PO masuk{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                <p class="mt-1 text-xs text-slate-500">
                    @if ($search !== '')
                        Coba kata kunci lain atau <a href="{{ route('invoices.index', ['tab' => 'po']) }}" class="font-semibold text-emerald-700">reset pencarian</a>.
                    @elseif (auth()->user()->canAccessFeature('invoices.manage'))
                        Klik <a href="{{ route('purchase-orders.create') }}" class="font-semibold text-emerald-700">Tambah PO Masuk</a> untuk memulai.
                    @else
                        Hubungi superadmin untuk menambah PO masuk.
                    @endif
                </p>
            </div>
        @endforelse
    </div>

    {{-- Tabel PO: desktop --}}
    <div class="hidden overflow-x-auto lg:block">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th scope="col" class="px-5 py-3 sm:px-6">No. PO Masuk</th>
                    <th scope="col" class="px-5 py-3 sm:px-6">Tanggal PO</th>
                    <th scope="col" class="px-5 py-3 sm:px-6">Customer Pengirim</th>
                    <th scope="col" class="px-5 py-3 text-right sm:px-6">Total</th>
                    <th scope="col" class="px-5 py-3 sm:px-6">Dokumen</th>
                    <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse ($purchaseOrders as $po)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                            <a href="{{ route('purchase-orders.show', $po) }}" class="font-mono text-xs font-semibold text-emerald-700 transition hover:text-emerald-800">{{ $po->po_no }}</a>
                            <p class="mt-0.5 text-xs text-slate-400">{{ number_format($po->items_count, 0, ',', '.') }} barang</p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $po->po_date->format('d/m/Y') }}</td>
                        <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">
                            {{ $po->customer_name }}
                            @if ($po->customer_npwp)
                                <p class="mt-0.5 font-mono text-[11px] font-normal text-slate-400">{{ $po->customer_npwp }}</p>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">Rp {{ \App\Support\NumberInput::rupiah($po->total_amount) }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-500 sm:px-6">
                            <p>PI: <span class="font-semibold text-slate-700">{{ $po->proforma_invoices_count }}</span> &middot; Invoice: <span class="font-semibold text-slate-700">{{ $po->invoices_count }}</span></p>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                            <div class="inline-flex items-center gap-3">
                                <a href="{{ route('purchase-orders.show', $po) }}" class="font-semibold text-emerald-700 transition hover:text-emerald-800">Lihat &amp; Cetak</a>
                                @if (auth()->user()->canAccessFeature('invoices.manage') && ! $po->hasLinkedDocuments())
                                    <a href="{{ route('purchase-orders.edit', $po) }}" class="font-semibold text-slate-600 transition hover:text-slate-800">Edit</a>
                                    <form method="POST" action="{{ route('purchase-orders.destroy', $po) }}" data-submit-guard data-confirm="Hapus PO masuk {{ $po->po_no }}? Data barang di dalam PO juga akan dihapus." data-loading-text="Menghapus...">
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
                            <p class="text-sm font-medium text-slate-700">Belum ada PO masuk{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                            <p class="mt-1 text-xs text-slate-500">
                                @if ($search !== '')
                                    Coba kata kunci lain atau <a href="{{ route('invoices.index', ['tab' => 'po']) }}" class="font-semibold text-emerald-700">reset pencarian</a>.
                                @elseif (auth()->user()->canAccessFeature('invoices.manage'))
                                    Klik <a href="{{ route('purchase-orders.create') }}" class="font-semibold text-emerald-700">Tambah PO Masuk</a> untuk memulai.
                                @else
                                    Hubungi superadmin untuk menambah PO masuk.
                                @endif
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($purchaseOrders->hasPages())
        <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
            {{ $purchaseOrders->links() }}
        </div>
    @endif
</div>
