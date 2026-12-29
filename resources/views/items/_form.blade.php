@php
    $isEdit = isset($item);
    $action = $isEdit ? route('items.update', $item) : route('items.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" data-submit-guard data-loading-text="Menyimpan...">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="sku" class="mb-1.5 block text-sm font-medium text-slate-800">SKU <span class="text-rose-500">*</span></label>
            <input
                id="sku"
                name="sku"
                type="text"
                value="{{ old('sku', $item->sku ?? '') }}"
                required
                placeholder="Contoh: KRT-001"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm uppercase text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('sku') border-rose-400 @enderror"
            >
            @error('sku')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="unit" class="mb-1.5 block text-sm font-medium text-slate-800">Satuan <span class="text-rose-500">*</span></label>
            <input
                id="unit"
                name="unit"
                type="text"
                list="unit-options"
                value="{{ old('unit', $item->unit ?? '') }}"
                required
                placeholder="pcs, roll, kg, lembar..."
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('unit') border-rose-400 @enderror"
            >
            <datalist id="unit-options">
                <option value="pcs"></option>
                <option value="roll"></option>
                <option value="kg"></option>
                <option value="lembar"></option>
                <option value="box"></option>
                <option value="pack"></option>
                <option value="liter"></option>
                <option value="meter"></option>
                <option value="m2"></option>
            </datalist>
            @error('unit')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="secondary_unit" class="mb-1.5 block text-sm font-medium text-slate-800">Satuan Konversi <span class="font-normal text-slate-400">(opsional)</span></label>
            <input
                id="secondary_unit"
                name="secondary_unit"
                type="text"
                list="unit-options"
                value="{{ old('secondary_unit', $item->secondary_unit ?? '') }}"
                placeholder="Contoh: m2"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('secondary_unit') border-rose-400 @enderror"
            >
            <p class="mt-1.5 text-xs text-slate-500">Satuan jual alternatif saat membuat invoice dari referensi surat jalan.</p>
            @error('secondary_unit')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="conversion_factor" class="mb-1.5 block text-sm font-medium text-slate-800">Nilai Konversi <span class="font-normal text-slate-400">(opsional)</span></label>
            <input
                id="conversion_factor"
                name="conversion_factor"
                type="number"
                min="0.001"
                step="0.001"
                value="{{ old('conversion_factor', $item->conversion_factor ?? '') }}"
                placeholder="Contoh: 400"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('conversion_factor') border-rose-400 @enderror"
            >
            <p class="mt-1.5 text-xs text-slate-500">Contoh: 1 ROLL = 400 m2, isi <span class="font-semibold">400</span>.</p>
            @error('conversion_factor')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Barang <span class="text-rose-500">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $item->name ?? '') }}"
                required
                placeholder="Contoh: Karton Box 30x20x15"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('name') border-rose-400 @enderror"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Barang <span class="text-rose-500">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $item->name ?? '') }}"
                required
                placeholder="Contoh: Karton Box 30x20x15"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('name') border-rose-400 @enderror"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="min_stock" class="mb-1.5 block text-sm font-medium text-slate-800">Stok Minimum <span class="text-rose-500">*</span></label>
            <input
                id="min_stock"
                name="min_stock"
                type="number"
                min="0"
                step="1"
                value="{{ old('min_stock', $item->min_stock ?? 0) }}"
                required
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('min_stock') border-rose-400 @enderror"
            >
            <p class="mt-1.5 text-xs text-slate-500">Indikator stok menipis muncul jika stok &le; nilai ini.</p>
            @error('min_stock')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        @if ($isEdit)
            <div>
                <span class="mb-1.5 block text-sm font-medium text-slate-800">Stok Saat Ini</span>
                <div class="flex h-[46px] items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm">
                    <span class="font-semibold tabular-nums text-slate-900">{{ number_format($item->current_stock, 0, ',', '.') }} {{ $item->unit }}</span>
                    <span class="text-xs text-slate-500">Ubah lewat mutasi</span>
                </div>
                <p class="mt-1.5 text-xs text-slate-500">Stok hanya berubah melalui form barang masuk/keluar agar tercatat di kartu stok.</p>
            </div>
        @else
            <div>
                <label for="opening_stock" class="mb-1.5 block text-sm font-medium text-slate-800">Stok Awal <span class="font-normal text-slate-400">(opsional)</span></label>
                <input
                    id="opening_stock"
                    name="opening_stock"
                    type="number"
                    min="0"
                    step="1"
                    value="{{ old('opening_stock', 0) }}"
                    class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('opening_stock') border-rose-400 @enderror"
                >
                <p class="mt-1.5 text-xs text-slate-500">Jika diisi, sistem otomatis mencatat mutasi masuk "Stok awal".</p>
                @error('opening_stock')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ route('items.index') }}" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 sm:py-2.5">
            Batal
        </a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 sm:py-2.5" data-loading-text="Menyimpan...">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                <path d="M17 21v-8H7v8M7 3v5h8" />
            </svg>
            <span data-button-label>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Barang' }}</span>
        </button>
    </div>
</form>
