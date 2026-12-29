@extends('layouts.app')

@section('title', 'Riwayat Mutasi')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Kartu Stok</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Riwayat Mutasi</h1>
            <p class="mt-1.5 text-sm text-slate-500">Catatan kronologis seluruh transaksi barang masuk dan keluar.</p>
        </div>
        <a href="{{ route('dashboard') }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
            Kembali ke Dashboard
        </a>
    </div>

    {{-- Form cepat mutasi --}}
    @if (auth()->user()->canAccessFeature('movements.create'))
        <div class="mb-6">
            @include('partials.movement-form', ['formItems' => $formItems, 'movementTitle' => 'Catat Mutasi Baru'])
        </div>
    @endif

    {{-- Ringkasan sesuai filter --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="flex items-center justify-between gap-4 rounded-2xl border border-emerald-100 bg-emerald-50/70 px-5 py-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Total Masuk (sesuai filter)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-emerald-800">{{ number_format($summary['in'], 0, ',', '.') }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 19V5M6 11l6-6 6 6" />
                </svg>
            </span>
        </div>
        <div class="flex items-center justify-between gap-4 rounded-2xl border border-rose-100 bg-rose-50/70 px-5 py-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-700">Total Keluar (sesuai filter)</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums text-rose-800">{{ number_format($summary['out'], 0, ',', '.') }}</p>
            </div>
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M6 13l6 6 6-6" />
                </svg>
            </span>
        </div>
    </div>

    {{-- Filter --}}
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <form method="GET" action="{{ route('movements.index') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 xl:items-end">
            <div>
                <label for="filter-item" class="mb-1.5 block text-sm font-medium text-slate-800">Barang</label>
                <select id="filter-item" name="item_id" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    <option value="">Semua barang</option>
                    @foreach ($items as $itemOption)
                        <option value="{{ $itemOption->id }}" @selected((string) $filters['item_id'] === (string) $itemOption->id)>
                            {{ $itemOption->sku }} — {{ $itemOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-customer" class="mb-1.5 block text-sm font-medium text-slate-800">Customer / PT</label>
                <select id="filter-customer" name="customer_id" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    <option value="">Semua customer</option>
                    @foreach ($customers as $customerOption)
                        <option value="{{ $customerOption->id }}" @selected((string) $filters['customer_id'] === (string) $customerOption->id)>
                            {{ $customerOption->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-type" class="mb-1.5 block text-sm font-medium text-slate-800">Tipe</label>
                <select id="filter-type" name="type" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    <option value="">Semua tipe</option>
                    <option value="in" @selected($filters['type'] === 'in')>Masuk (in)</option>
                    <option value="out" @selected($filters['type'] === 'out')>Keluar (out)</option>
                </select>
            </div>

            <div>
                <label for="filter-from" class="mb-1.5 block text-sm font-medium text-slate-800">Dari tanggal</label>
                <input id="filter-from" name="date_from" type="date" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>

            <div>
                <label for="filter-to" class="mb-1.5 block text-sm font-medium text-slate-800">Sampai tanggal</label>
                <input id="filter-to" name="date_to" type="date" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                    Terapkan
                </button>
                <a href="{{ route('movements.index') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                    Reset
                </a>
            </div>
        </form>
    </div>

    {{-- Tabel mutasi --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5 sm:p-6">
            <h2 class="text-base font-semibold text-slate-900">Daftar Mutasi</h2>
            <p class="mt-1 text-sm text-slate-500">Menampilkan {{ $movements->total() }} transaksi. Transaksi berstatus Dibatalkan tidak dihitung dalam total masuk/keluar.</p>
            @if (auth()->user()->isSuperAdmin())
                <p class="mt-1.5 text-xs text-amber-700">Khusus superadmin: gunakan <span class="font-semibold">Batalkan</span> agar riwayat dan alasan tetap tersimpan, atau <span class="font-semibold">Hapus</span> untuk menghapus permanen.</p>
            @endif
        </div>

        {{-- Tampilan kartu untuk mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($movements as $movement)
                @php
                    $movementLabel = $movement->isProduction() ? 'Produksi' : ($movement->isIn() ? 'Barang masuk' : 'Barang keluar');
                    $itemLabel = $movement->item?->name ?? 'Barang dihapus';
                    $unitLabel = $movement->item?->unit ?? '';
                    $deleteMessage = $movement->isCancelled()
                        ? "Transaksi {$movementLabel} {$itemLabel} sudah dibatalkan. Menghapus permanen akan menghilangkan riwayat ini tanpa mengubah stok lagi."
                        : ($movement->isIn()
                            ? "Stok {$itemLabel} akan dikurangi {$movement->quantity} {$unitLabel} untuk membalik transaksi masuk ini. Riwayat akan hilang permanen."
                            : "Stok {$itemLabel} akan ditambah {$movement->quantity} {$unitLabel} untuk membalik transaksi keluar ini. Riwayat akan hilang permanen.");
                @endphp
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $itemLabel }}</p>
                            <p class="mt-0.5 font-mono text-xs text-slate-400">{{ $movement->item?->sku }} &middot; {{ $movement->moved_at->format('d/m/Y H:i') }}</p>
                        </div>
                        <p class="flex-shrink-0 whitespace-nowrap text-right text-sm font-semibold tabular-nums {{ $movement->isCancelled() ? 'text-slate-400 line-through' : ($movement->isIn() ? 'text-emerald-600' : 'text-rose-600') }}">
                            {{ $movement->isIn() ? '+' : '−' }}{{ number_format($movement->quantity, 0, ',', '.') }}
                            <span class="text-xs font-normal text-slate-400">{{ $movement->item?->unit }}</span>
                        </p>
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        @if ($movement->isIn())
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Masuk</span>
                        @else
                            <span class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">Keluar</span>
                        @endif
                        @if ($movement->isProduction())
                            <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">Produksi</span>
                        @endif
                        @if ($movement->isCancelled())
                            <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700">Dibatalkan</span>
                        @endif
                    </div>

                    @if ($movement->invoiceItem?->invoice)
                        <a href="{{ route('invoices.show', $movement->invoiceItem->invoice) }}" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                            Sudah ditagih &middot; {{ $movement->invoiceItem->invoice->invoice_no }}
                        </a>
                    @elseif ($movement->type === 'out' && ! $movement->isCancelled() && $movement->reference_no && auth()->user()->canAccessFeature('invoices.manage'))
                        <a href="{{ route('invoices.create', ['reference' => $movement->reference_no]) }}#referensi" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-semibold text-sky-700 transition hover:bg-sky-100">
                            Buat Invoice dari Referensi
                        </a>
                    @endif

                    <dl class="mt-3 space-y-1.5 text-xs">
                        @if ($movement->customer)
                            <div class="flex gap-2">
                                <dt class="w-20 flex-shrink-0 text-slate-400">Customer</dt>
                                <dd class="min-w-0 text-slate-600">
                                    {{ $movement->customer->name }}
                                    @if ($movement->customer->npwp)
                                        <span class="block font-mono tabular-nums text-slate-400">{{ $movement->customer->npwp }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div class="flex gap-2">
                            <dt class="w-20 flex-shrink-0 text-slate-400">Referensi</dt>
                            <dd class="min-w-0 break-words font-mono text-slate-600">{{ $movement->reference_no ?? '—' }}</dd>
                        </div>
                        @if ($movement->note)
                            <div class="flex gap-2">
                                <dt class="w-20 flex-shrink-0 text-slate-400">Catatan</dt>
                                <dd class="min-w-0 break-words text-slate-600">{{ $movement->note }}</dd>
                            </div>
                        @endif
                        @if ($movement->isCancelled())
                            <div class="flex gap-2">
                                <dt class="w-20 flex-shrink-0 text-slate-400">Dibatalkan</dt>
                                <dd class="min-w-0 text-slate-600">
                                    {{ $movement->cancelled_at?->format('d/m/Y H:i') }}
                                    <span class="block text-slate-400">oleh {{ $movement->cancelledBy?->name ?? 'Pengguna dihapus' }}</span>
                                    @if ($movement->cancel_reason)
                                        <span class="mt-0.5 block break-words text-rose-600">Alasan: {{ $movement->cancel_reason }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </dl>

                    @if (auth()->user()->isSuperAdmin())
                        <div class="mt-3 flex gap-2 border-t border-slate-100 pt-3">
                            @if (! $movement->isCancelled())
                                <button
                                    type="button"
                                    data-cancel-movement
                                    data-action="{{ route('movements.cancel', $movement) }}"
                                    data-label="{{ $movementLabel }}"
                                    data-item="{{ $itemLabel }}"
                                    data-quantity="{{ $movement->quantity }}"
                                    data-unit="{{ $unitLabel }}"
                                    data-type="{{ $movement->type }}"
                                    class="flex-1 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-800 transition hover:bg-amber-100"
                                >
                                    Batalkan
                                </button>
                            @endif
                            <form
                                method="POST"
                                action="{{ route('movements.destroy', $movement) }}"
                                class="flex-1"
                                data-confirm="{{ $deleteMessage }}"
                                data-confirm-title="Hapus Permanen Transaksi?"
                                data-confirm-ok="Ya, Hapus Permanen"
                                data-submit-guard
                                data-loading-text="Menghapus..."
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-5 py-12 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Tidak ada mutasi yang sesuai filter.</p>
                    <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau catat mutasi baru melalui form di atas.</p>
                </div>
            @endforelse
        </div>

        {{-- Tampilan tabel untuk desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-28 px-5 py-3 sm:px-6">Waktu</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Barang</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Customer / PT</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Tipe</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Jumlah</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">No. Referensi</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Catatan</th>
                        @if (auth()->user()->isSuperAdmin())
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($movements as $movement)
                        @php
                            $movementLabel = $movement->isProduction() ? 'Produksi' : ($movement->isIn() ? 'Barang masuk' : 'Barang keluar');
                            $itemLabel = $movement->item?->name ?? 'Barang dihapus';
                            $unitLabel = $movement->item?->unit ?? '';
                            $deleteMessage = $movement->isCancelled()
                                ? "Transaksi {$movementLabel} {$itemLabel} sudah dibatalkan. Menghapus permanen akan menghilangkan riwayat ini tanpa mengubah stok lagi."
                                : ($movement->isIn()
                                    ? "Stok {$itemLabel} akan dikurangi {$movement->quantity} {$unitLabel} untuk membalik transaksi masuk ini. Riwayat akan hilang permanen."
                                    : "Stok {$itemLabel} akan ditambah {$movement->quantity} {$unitLabel} untuk membalik transaksi keluar ini. Riwayat akan hilang permanen.");
                        @endphp
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="w-28 px-5 py-3.5 align-top leading-snug tabular-nums text-slate-500 sm:px-6">
                                <span class="block whitespace-nowrap">{{ $movement->moved_at->format('d/m/Y') }}</span>
                                <span class="mt-0.5 block whitespace-nowrap text-xs text-slate-400">{{ $movement->moved_at->format('H:i') }}</span>
                            </td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $itemLabel }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ $movement->item?->sku }}</p>
                            </td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $movement->customer?->name ?? '—' }}</p>
                                @if ($movement->customer?->npwp)
                                    <p class="font-mono text-xs tabular-nums text-slate-400">{{ $movement->customer->npwp }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($movement->isIn())
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 19V5M6 11l6-6 6 6" />
                                            </svg>
                                            Masuk
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 5v14M6 13l6 6 6-6" />
                                            </svg>
                                            Keluar
                                        </span>
                                    @endif
                                    @if ($movement->isProduction())
                                        <span class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">Produksi</span>
                                    @endif
                                    @if ($movement->isCancelled())
                                        <span class="inline-flex items-center rounded-full bg-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700">Dibatalkan</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $movement->isCancelled() ? 'text-slate-400 line-through' : ($movement->isIn() ? 'text-emerald-600' : 'text-rose-600') }}">
                                {{ $movement->isIn() ? '+' : '−' }}{{ number_format($movement->quantity, 0, ',', '.') }}
                                <span class="text-xs font-normal text-slate-400">{{ $movement->item?->unit }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-500 sm:px-6">
                                <span class="block font-mono text-xs">{{ $movement->reference_no ?? '—' }}</span>
                                @if ($movement->invoiceItem?->invoice)
                                    <a href="{{ route('invoices.show', $movement->invoiceItem->invoice) }}" class="mt-1.5 inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                        Ditagih &middot; {{ $movement->invoiceItem->invoice->invoice_no }}
                                    </a>
                                @elseif ($movement->type === 'out' && ! $movement->isCancelled() && $movement->reference_no && auth()->user()->canAccessFeature('invoices.manage'))
                                    <a href="{{ route('invoices.create', ['reference' => $movement->reference_no]) }}#referensi" class="mt-1.5 inline-flex items-center rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-100">
                                        Buat Invoice
                                    </a>
                                @endif
                            </td>
                            <td class="max-w-xs px-5 py-3.5 text-slate-500 sm:px-6">
                                <span class="line-clamp-2">{{ $movement->note ?: '—' }}</span>
                                @if ($movement->isCancelled())
                                    <div class="mt-1.5 rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">
                                        <p class="font-semibold text-slate-700">Dibatalkan {{ $movement->cancelled_at?->format('d/m/Y H:i') }}</p>
                                        <p class="text-slate-500">oleh {{ $movement->cancelledBy?->name ?? 'Pengguna dihapus' }}</p>
                                        @if ($movement->cancel_reason)
                                            <p class="mt-0.5 break-words text-rose-600">Alasan: {{ $movement->cancel_reason }}</p>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            @if (auth()->user()->isSuperAdmin())
                                <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                    <div class="flex items-center justify-end gap-2">
                                        @if (! $movement->isCancelled())
                                            <button
                                                type="button"
                                                data-cancel-movement
                                                data-action="{{ route('movements.cancel', $movement) }}"
                                                data-label="{{ $movementLabel }}"
                                                data-item="{{ $itemLabel }}"
                                                data-quantity="{{ $movement->quantity }}"
                                                data-unit="{{ $unitLabel }}"
                                                data-type="{{ $movement->type }}"
                                                class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-100"
                                            >
                                                Batalkan
                                            </button>
                                        @endif
                                        <form
                                            method="POST"
                                            action="{{ route('movements.destroy', $movement) }}"
                                            class="inline-flex"
                                            data-confirm="{{ $deleteMessage }}"
                                            data-confirm-title="Hapus Permanen Transaksi?"
                                            data-confirm-ok="Ya, Hapus Permanen"
                                            data-submit-guard
                                            data-loading-text="Menghapus..."
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isSuperAdmin() ? 8 : 7 }}" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Tidak ada mutasi yang sesuai filter.</p>
                                <p class="mt-1 text-xs text-slate-500">Coba ubah filter atau catat mutasi baru melalui form di atas.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $movements->links() }}
            </div>
        @endif
    </div>

    @if (auth()->user()->isSuperAdmin())
        {{-- Dialog pembatalan dengan alasan --}}
        <dialog id="cancel-movement-dialog" class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="cancel-movement-title">
            <form id="cancel-movement-form" method="POST" action="" class="p-6" data-submit-guard data-loading-text="Membatalkan...">
                @csrf
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7L3 8" />
                        <path d="M3 3v5h5" />
                    </svg>
                </span>
                <h2 id="cancel-movement-title" class="mt-4 text-center text-base font-semibold text-slate-900">Batalkan Transaksi?</h2>
                <p class="mt-1.5 text-center text-sm font-medium text-slate-600" data-cancel-summary></p>
                <p class="mt-1 text-center text-xs text-slate-500" data-cancel-impact></p>
                <div class="mt-5">
                    <label for="cancel-reason" class="mb-1.5 block text-sm font-medium text-slate-800">Alasan pembatalan</label>
                    <textarea
                        id="cancel-reason"
                        name="reason"
                        rows="3"
                        required
                        maxlength="500"
                        placeholder="Contoh: salah input jumlah atau salah pilih customer"
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                    ></textarea>
                </div>
                <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row">
                    <button type="button" class="flex-1 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50" data-cancel-close>Batal</button>
                    <button type="submit" class="flex-1 rounded-full bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700">
                        <span data-button-label>Batalkan Transaksi</span>
                    </button>
                </div>
            </form>
        </dialog>

        <script>
            (function () {
                const dialog = document.getElementById('cancel-movement-dialog');
                const form = document.getElementById('cancel-movement-form');

                if (!dialog || !form) {
                    return;
                }

                const summary = dialog.querySelector('[data-cancel-summary]');
                const impact = dialog.querySelector('[data-cancel-impact]');
                const reason = document.getElementById('cancel-reason');
                const closeButton = dialog.querySelector('[data-cancel-close]');

                function closeDialog() {
                    if (dialog.open) {
                        dialog.close();
                    }
                }

                document.querySelectorAll('[data-cancel-movement]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        const label = button.dataset.label || 'Transaksi';
                        const itemName = button.dataset.item || 'barang';
                        const quantity = button.dataset.quantity || '0';
                        const unit = button.dataset.unit || '';
                        const unitSuffix = unit ? ' ' + unit : '';
                        const isIncoming = button.dataset.type === 'in';

                        form.action = button.dataset.action || '';
                        form.dataset.submitting = '0';
                        delete form.dataset.confirmed;

                        if (summary) {
                            summary.textContent = label + ' · ' + itemName + ' · ' + quantity + unitSuffix;
                        }

                        if (impact) {
                            impact.textContent = isIncoming
                                ? 'Stok ' + itemName + ' akan dikurangi ' + quantity + unitSuffix + ' untuk membalik penambahan sebelumnya.'
                                : 'Stok ' + itemName + ' akan ditambah ' + quantity + unitSuffix + ' untuk membalik pengurangan sebelumnya.';
                        }

                        if (reason) {
                            reason.value = '';
                        }

                        dialog.showModal();

                        if (reason) {
                            reason.focus();
                        }
                    });
                });

                if (closeButton) {
                    closeButton.addEventListener('click', closeDialog);
                }

                dialog.addEventListener('click', function (event) {
                    if (event.target === dialog) {
                        closeDialog();
                    }
                });
            })();
        </script>
    @endif
@endsection
