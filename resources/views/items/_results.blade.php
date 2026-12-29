{{-- Kartu barang: tampilan mobile & tablet --}}
<div class="divide-y divide-slate-100 bg-white lg:hidden">
    @forelse ($items as $item)
        <div class="p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-mono text-xs font-medium text-slate-500">{{ $item->sku }}</p>
                    <p class="mt-0.5 text-sm font-semibold text-slate-900">{{ $item->name }}</p>
                </div>
                @if ($item->isLowStock())
                    <span class="inline-flex flex-shrink-0 items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        Menipis
                    </span>
                @else
                    <span class="inline-flex flex-shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                        Aman
                    </span>
                @endif
            </div>
            <div class="mt-3 flex items-end justify-between gap-3">
                <div class="flex gap-5">
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-slate-400">Stok saat ini</p>
                        <p class="mt-0.5 text-base font-semibold tabular-nums {{ $item->isLowStock() ? 'text-amber-600' : 'text-slate-900' }}">
                            {{ number_format($item->current_stock, 0, ',', '.') }}
                            <span class="text-xs font-normal text-slate-500">{{ $item->unit }}</span>
                        </p>
                        @if ($item->secondary_unit && $item->conversion_factor)
                            <p class="mt-0.5 text-xs tabular-nums text-slate-400">1 {{ $item->unit }} = {{ \App\Support\NumberInput::format((string) $item->conversion_factor, 3) }} {{ $item->secondary_unit }}</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-[11px] uppercase tracking-wide text-slate-400">Stok min.</p>
                        <p class="mt-0.5 text-base font-semibold tabular-nums text-slate-600">{{ number_format($item->min_stock, 0, ',', '.') }}</p>
                    </div>
                </div>
                @if (auth()->user()->canAccessFeature('items.manage'))
                    <div class="flex flex-shrink-0 items-center gap-2">
                        <a href="{{ route('items.edit', $item) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                        <form method="POST" action="{{ route('items.destroy', $item) }}" data-submit-guard data-confirm="Hapus barang {{ $item->name }}? Riwayat mutasinya akan tetap tersimpan." data-loading-text="Menghapus...">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                                <span data-button-label>Hapus</span>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="px-5 py-10 text-center sm:px-6">
            <p class="text-sm font-medium text-slate-700">Belum ada barang{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
            <p class="mt-1 text-xs text-slate-500">
                @if ($search !== '')
                    Coba kata kunci lain atau <a href="{{ route('items.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                @elseif (auth()->user()->canAccessFeature('items.manage'))
                    Klik <a href="{{ route('items.create') }}" class="font-semibold text-sky-700">Tambah Barang</a> untuk memulai.
                @else
                    Hubungi superadmin untuk menambahkan data barang.
                @endif
            </p>
        </div>
    @endforelse
</div>

{{-- Tabel barang: tampilan desktop --}}
<div class="hidden overflow-x-auto lg:block">
    <table class="min-w-full divide-y divide-slate-200 text-sm">
        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
            <tr>
                <th scope="col" class="px-5 py-3 sm:px-6">SKU</th>
                <th scope="col" class="px-5 py-3 sm:px-6">Nama Barang</th>
                <th scope="col" class="px-5 py-3 sm:px-6">Satuan</th>
                <th scope="col" class="px-5 py-3 text-right sm:px-6">Stok Saat Ini</th>
                <th scope="col" class="px-5 py-3 text-right sm:px-6">Stok Min.</th>
                <th scope="col" class="px-5 py-3 sm:px-6">Status</th>
                @if (auth()->user()->canAccessFeature('items.manage'))
                    <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 bg-white">
            @forelse ($items as $item)
                <tr class="transition hover:bg-slate-50/70">
                    <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-medium text-slate-500 sm:px-6">{{ $item->sku }}</td>
                    <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $item->name }}</td>
                    <td class="whitespace-nowrap px-5 py-3.5 text-slate-500 sm:px-6">
                        {{ $item->unit }}
                        @if ($item->secondary_unit && $item->conversion_factor)
                            <span class="block text-xs tabular-nums text-slate-400">1 {{ $item->unit }} = {{ \App\Support\NumberInput::format((string) $item->conversion_factor, 3) }} {{ $item->secondary_unit }}</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums {{ $item->isLowStock() ? 'text-amber-600' : 'text-slate-900' }} sm:px-6">{{ number_format($item->current_stock, 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap px-5 py-3.5 text-right tabular-nums text-slate-500 sm:px-6">{{ number_format($item->min_stock, 0, ',', '.') }}</td>
                    <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                        @if ($item->isLowStock())
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                Menipis
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                Aman
                            </span>
                        @endif
                    </td>
                    @if (auth()->user()->canAccessFeature('items.manage'))
                        <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                            <div class="inline-flex items-center gap-3">
                                <a href="{{ route('items.edit', $item) }}" class="font-semibold text-sky-700 transition hover:text-sky-800">Edit</a>
                                <form method="POST" action="{{ route('items.destroy', $item) }}" data-submit-guard data-confirm="Hapus barang {{ $item->name }}? Riwayat mutasinya akan tetap tersimpan." data-loading-text="Menghapus...">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="font-semibold text-rose-600 transition hover:text-rose-700" data-loading-text="Menghapus...">
                                        <span data-button-label>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->canAccessFeature('items.manage') ? 7 : 6 }}" class="px-6 py-12 text-center">
                        <p class="text-sm font-medium text-slate-700">Belum ada barang{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                        <p class="mt-1 text-xs text-slate-500">
                            @if ($search !== '')
                                Coba kata kunci lain atau <a href="{{ route('items.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                            @elseif (auth()->user()->canAccessFeature('items.manage'))
                                Klik <a href="{{ route('items.create') }}" class="font-semibold text-sky-700">Tambah Barang</a> untuk memulai.
                            @else
                                Hubungi superadmin untuk menambahkan data barang.
                            @endif
                        </p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($items->hasPages())
    <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
        {{ $items->links() }}
    </div>
@endif
