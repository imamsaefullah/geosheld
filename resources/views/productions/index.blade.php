@extends('layouts.app')

@section('title', 'Produksi')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Produksi</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Produksi Harian</h1>
            <p class="mt-1.5 text-sm text-slate-500">Catat barang yang diproduksi hari ini. Stok otomatis bertambah dan tercatat di riwayat mutasi.</p>
        </div>
        @if (auth()->user()->canAccessFeature('movements.view'))
            <a href="{{ route('movements.index') }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                Riwayat Mutasi
            </a>
        @endif
    </div>

    {{-- Ringkasan produksi hari ini --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3">
        <div class="col-span-2 rounded-2xl border border-violet-100 bg-violet-50/70 p-4 shadow-sm sm:p-5 lg:col-span-1">
            <div class="flex items-center justify-between gap-3">
                <p class="text-xs font-medium text-violet-700 sm:text-sm">Produksi Hari Ini</p>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-700 sm:h-10 sm:w-10 sm:rounded-xl">
                    <svg class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 flex items-baseline gap-1.5 sm:mt-3">
                <span class="text-2xl font-semibold tracking-tight tabular-nums text-violet-900 sm:text-3xl">{{ number_format($todayTotal, 0, ',', '.') }}</span>
                <span class="text-sm font-semibold text-violet-700 sm:text-base">{{ $todayUnit }}</span>
            </p>
            <p class="mt-1 text-[11px] text-violet-700/80 sm:text-xs">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium leading-snug text-slate-500 sm:text-sm">Transaksi Produksi</p>
                <span class="hidden h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M7 7h11l-3-3m3 3-3 3M17 17H6l3 3m-3-3 3-3" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-3 sm:text-3xl">{{ number_format($todayTransactionCount, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] leading-snug text-slate-500 sm:text-xs">Entri produksi yang dicatat hari ini</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-medium leading-snug text-slate-500 sm:text-sm">Jenis Barang Diproduksi</p>
                <span class="hidden h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-600 sm:flex">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                        <path d="m3 8 9 5 9-5M12 13v8" />
                    </svg>
                </span>
            </div>
            <p class="mt-2.5 text-2xl font-semibold tracking-tight tabular-nums text-slate-900 sm:mt-3 sm:text-3xl">{{ number_format($todayItemCount, 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] leading-snug text-slate-500 sm:text-xs">Barang berbeda yang diproduksi hari ini</p>
        </div>
    </div>

    {{-- Form input produksi --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Catat Produksi</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih barang dan masukkan jumlah yang selesai diproduksi.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 19V5M6 11l6-6 6 6" />
                </svg>
                Menambah stok
            </span>
        </div>

        @if (! auth()->user()->canAccessFeature('productions.create'))
            <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                Role admin Anda belum memiliki akses untuk mencatat produksi. Hubungi superadmin untuk meminta akses fitur ini.
            </div>
        @elseif ($items->isEmpty())
            <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
                @if (auth()->user()->canAccessFeature('items.manage'))
                    Belum ada barang. <a href="{{ route('items.create') }}" class="font-semibold text-sky-700 hover:text-sky-800">Tambahkan barang terlebih dahulu</a> untuk mulai mencatat produksi.
                @else
                    Belum ada barang. Hubungi superadmin untuk menambahkan data barang.
                @endif
            </div>
        @else
            <form method="POST" action="{{ route('productions.store') }}" class="mt-5 space-y-4" data-submit-guard data-loading-text="Menyimpan...">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="production-item" class="mb-1.5 block text-sm font-medium text-slate-800">Barang yang Diproduksi</label>
                        <select id="production-item" name="item_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                            <option value="" data-unit="">Pilih barang...</option>
                            @foreach ($items as $itemOption)
                                <option value="{{ $itemOption->id }}" data-unit="{{ $itemOption->unit }}" @selected((string) old('item_id') === (string) $itemOption->id)>
                                    {{ $itemOption->sku }} — {{ $itemOption->name }} (stok saat ini: {{ number_format($itemOption->current_stock, 0, ',', '.') }} {{ $itemOption->unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="production-quantity" class="mb-1.5 block text-sm font-medium text-slate-800">
                            Jumlah Produksi (<span data-production-unit>roll</span>)
                        </label>
                        <input
                            id="production-quantity"
                            name="quantity"
                            type="number"
                            min="1"
                            step="1"
                            value="{{ old('quantity') }}"
                            required
                            placeholder="Contoh: 40"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('quantity') border-rose-400 @enderror"
                        >
                        @error('quantity')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="production-date" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Produksi</label>
                        <input
                            id="production-date"
                            name="production_date"
                            type="date"
                            value="{{ old('production_date', $todayDate) }}"
                            max="{{ $todayDate }}"
                            required
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('production_date') border-rose-400 @enderror"
                        >
                        @error('production_date')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="production-note" class="mb-1.5 block text-sm font-medium text-slate-800">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input
                            id="production-note"
                            name="note"
                            type="text"
                            value="{{ old('note') }}"
                            placeholder="Contoh: shift pagi / line 1"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                        >
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-sky-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 sm:w-auto sm:py-2.5" data-loading-text="Menyimpan...">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                            <path d="M17 21v-8H7v8M7 3v5h8" />
                        </svg>
                        <span data-button-label>Simpan Produksi</span>
                    </button>
                </div>
            </form>
        @endif
    </div>

    {{-- Daftar produksi --}}
    <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Produksi</h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $selectedDate->locale('id')->translatedFormat('l, d F Y') }} &middot;
                    Total {{ number_format($selectedTotal, 0, ',', '.') }} {{ $todayUnit }}
                </p>
                @if (auth()->user()->isSuperAdmin())
                    <p class="mt-1 text-xs text-amber-700">Salah input produksi? Batalkan atau hapus transaksinya melalui <a href="{{ route('movements.index') }}" class="font-semibold underline">Riwayat Mutasi</a>.</p>
                @endif
            </div>
            <form method="GET" action="{{ route('productions.index') }}" class="flex w-full flex-wrap items-end gap-2 sm:w-auto">
                <div class="min-w-0 flex-1 sm:flex-none">
                    <label for="production-filter-date" class="mb-1.5 block text-xs font-medium text-slate-500">Tanggal</label>
                    <input
                        id="production-filter-date"
                        type="date"
                        name="date"
                        value="{{ $selectedDate->toDateString() }}"
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 sm:w-40 sm:py-2"
                    >
                </div>
                <button type="submit" class="flex-shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 sm:py-2">Tampilkan</button>
                @if ($selectedDate->toDateString() !== $todayDate)
                    <a href="{{ route('productions.index') }}" class="flex-shrink-0 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 sm:py-2">Hari ini</a>
                @endif
            </form>
        </div>

        {{-- Tampilan kartu untuk mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($productions as $production)
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $production->item?->name ?? 'Barang dihapus' }}</p>
                            <p class="mt-0.5 font-mono text-xs text-slate-400">{{ $production->item?->sku }}</p>
                        </div>
                        <p class="flex-shrink-0 whitespace-nowrap text-right text-sm font-semibold tabular-nums text-violet-700">
                            +{{ number_format($production->quantity, 0, ',', '.') }} {{ $production->item?->unit }}
                        </p>
                    </div>
                    <p class="mt-2 text-xs tabular-nums text-slate-500">
                        {{ $production->moved_at->format('d/m/Y H:i') }}
                        @if ($production->reference_no)
                            &middot; <span class="font-mono">{{ $production->reference_no }}</span>
                        @endif
                    </p>
                    @if ($production->note)
                        <p class="mt-1.5 text-xs text-slate-500">{{ $production->note }}</p>
                    @endif
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Belum ada produksi pada tanggal ini.</p>
                    <p class="mt-1 text-xs text-slate-500">Catat produksi melalui form di atas untuk menambah stok barang.</p>
                </div>
            @endforelse
        </div>

        {{-- Tampilan tabel untuk desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Waktu</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Barang</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Jumlah</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">No. Referensi</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($productions as $production)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-500 sm:px-6">{{ $production->moved_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $production->item?->name ?? 'Barang dihapus' }}</p>
                                <p class="font-mono text-xs text-slate-400">{{ $production->item?->sku }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-violet-700 sm:px-6">
                                +{{ number_format($production->quantity, 0, ',', '.') }} {{ $production->item?->unit }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-slate-500 sm:px-6">{{ $production->reference_no ?? '—' }}</td>
                            <td class="px-5 py-3.5 text-slate-500 sm:px-6">{{ $production->note ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada produksi pada tanggal ini.</p>
                                <p class="mt-1 text-xs text-slate-500">Catat produksi melalui form di atas untuk menambah stok barang.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($productions->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $productions->links() }}
            </div>
        @endif
    </div>

    <script>
        (function () {
            const itemSelect = document.getElementById('production-item');
            const unitLabels = document.querySelectorAll('[data-production-unit]');

            if (!itemSelect || unitLabels.length === 0) {
                return;
            }

            function syncUnit() {
                const selected = itemSelect.options[itemSelect.selectedIndex];
                const unit = selected && selected.dataset.unit ? selected.dataset.unit : 'roll';

                unitLabels.forEach(function (label) {
                    label.textContent = unit.toLowerCase();
                });
            }

            itemSelect.addEventListener('change', syncUnit);
            syncUnit();
        })();
    </script>
@endsection
