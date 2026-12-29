@php
    use App\Support\NumberInput;

    $isEdit = isset($purchaseOrder);
    $action = $isEdit ? route('purchase-orders.update', $purchaseOrder) : route('purchase-orders.store');

    $defaultItems = $isEdit
        ? $purchaseOrder->items->map(fn ($item) => [
            'description' => $item->description,
            'quantity' => (float) $item->quantity,
            'unit' => $item->unit,
            'unit_price' => (float) $item->unit_price,
        ])->all()
        : [];

    $items = old('items', $defaultItems);

    if (! is_array($items) || count($items) === 0) {
        $items = [['description' => '', 'quantity' => '', 'unit' => '', 'unit_price' => '']];
    }

    $items = array_values($items);

    $displayInput = function (mixed $value, int $decimals): string {
        if ($value === null || $value === '') {
            return '';
        }

        $normalized = NumberInput::normalize($value);

        return is_numeric($normalized) ? NumberInput::format($normalized, $decimals) : (string) $value;
    };

    $selectedCustomerId = (string) old('customer_id', $purchaseOrder->customer_id ?? '');
    $poNoValue = old('po_no', $purchaseOrder->po_no ?? '');
    $poDateValue = old('po_date', $isEdit ? $purchaseOrder->po_date->format('Y-m-d') : now()->toDateString());
    $customerNameValue = old('customer_name', $purchaseOrder->customer_name ?? '');
    $customerNpwpValue = old('customer_npwp', $purchaseOrder->customer_npwp ?? '');
    $customerAddressValue = old('customer_address', $purchaseOrder->customer_address ?? '');

    $ppnRateRaw = old('ppn_rate', $purchaseOrder->ppn_rate ?? 12);
    $ppnRateNormalized = NumberInput::normalize($ppnRateRaw);
    $ppnRateNumeric = is_numeric($ppnRateNormalized) ? (float) $ppnRateNormalized : 12.0;
    $ppnRateDisplay = $displayInput($ppnRateRaw, 2);

    $initialSubtotal = 0.0;
    foreach ($items as $item) {
        if (! is_array($item)) {
            continue;
        }
        $quantity = NumberInput::normalize($item['quantity'] ?? '');
        $unitPrice = NumberInput::normalize($item['unit_price'] ?? '');
        if (is_numeric($quantity) && is_numeric($unitPrice)) {
            $initialSubtotal += round(round((float) $quantity, 3) * round((float) $unitPrice, 6), 2);
        }
    }
    $initialSubtotal = round($initialSubtotal, 2);
    $initialDpp = round($initialSubtotal * 11 / 12, 2);
    $initialPpn = round($initialDpp * $ppnRateNumeric / 100, 2);
    $initialTotal = round($initialSubtotal + $initialPpn, 2);

    $inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15';
@endphp

<form id="po-form" method="POST" action="{{ $action }}" class="space-y-6" data-submit-guard data-loading-text="Menyimpan...">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Informasi PO masuk & customer --}}
    <section class="space-y-4">
        <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 3h9l3 3v15H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                    <path d="M15 3v4h4M8 11h7M8 15h7M8 19h4" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-slate-900">Informasi PO Masuk</h2>
                <p class="mt-0.5 text-sm text-slate-500">PO masuk mencatat pesanan yang dikirim customer ke perusahaan. Setelah disimpan, PO masuk dapat dijadikan rujukan untuk membuat PI atau langsung Invoice.</p>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-6">
            <div class="sm:col-span-3">
                <label for="po_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. PO Masuk / PO Customer <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="po_no" name="po_no" type="text" value="{{ $poNoValue }}" placeholder="{{ $isEdit ? '' : $nextPoNo }}" autocomplete="off" class="{{ $inputClass }} font-mono @error('po_no') border-rose-400 @enderror">
                <p class="mt-1.5 text-xs text-slate-500">
                    @if ($isEdit)
                        Kosongkan untuk mempertahankan nomor saat ini.
                    @else
                        Isi nomor PO dari customer, atau kosongkan untuk penomoran otomatis internal. Nomor berikutnya: <span class="font-mono font-semibold text-slate-700">{{ $nextPoNo }}</span>
                    @endif
                </p>
                @error('po_no')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-3">
                <label for="po_date" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal PO Masuk <span class="text-rose-500">*</span></label>
                <input id="po_date" name="po_date" type="date" value="{{ $poDateValue }}" required class="{{ $inputClass }} tabular-nums @error('po_date') border-rose-400 @enderror">
                @error('po_date')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-6">
                <label for="customer_id" class="mb-1.5 block text-sm font-medium text-slate-800">Pilih Customer <span class="font-normal text-slate-400">(opsional)</span></label>
                <select id="customer_id" name="customer_id" class="{{ $inputClass }} @error('customer_id') border-rose-400 @enderror">
                    <option value="">—Isi manual / pilih dari master customer —/option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" data-npwp="{{ $customer->npwp }}" data-address="{{ $customer->address }}" @selected($selectedCustomerId === (string) $customer->id)>{{ $customer->name }} —{{ $customer->npwp }}</option>
                    @endforeach
                </select>
                @error('customer_id')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-4">
                <label for="customer_name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Customer <span class="text-rose-500">*</span></label>
                <input id="customer_name" name="customer_name" type="text" value="{{ $customerNameValue }}" required placeholder="Contoh: PT. DAPENG MAOYI INDONESIA" class="{{ $inputClass }} @error('customer_name') border-rose-400 @enderror">
                @error('customer_name')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-2">
                <label for="customer_npwp" class="mb-1.5 block text-sm font-medium text-slate-800">NPWP Customer</label>
                <input id="customer_npwp" name="customer_npwp" type="text" value="{{ $customerNpwpValue }}" placeholder="50.616.812.9-451.000" class="{{ $inputClass }} font-mono tabular-nums @error('customer_npwp') border-rose-400 @enderror">
                @error('customer_npwp')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="sm:col-span-6">
                <label for="customer_address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Customer</label>
                <textarea id="customer_address" name="customer_address" rows="3" placeholder="Alamat lengkap customer pengirim PO" class="{{ $inputClass }} @error('customer_address') border-rose-400 @enderror">{{ $customerAddressValue }}</textarea>
                @error('customer_address')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    {{-- Barang --}}
    <section class="space-y-4 border-t border-slate-100 pt-6">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 8 12 3 3 8v8l9 5 9-5V8Zm-9 5v8m-9-5 9 5 9-5M3 8l9 5 9-5" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-slate-900">Barang dalam PO Masuk</h2>
                <p class="mt-0.5 text-sm text-slate-500">Tambahkan barang yang tercantum dalam PO masuk dari customer. Subtotal, DPP, PPN, dan total dihitung otomatis di server.</p>
            </div>
        </div>

        <div class="rounded-xl border border-sky-100 bg-sky-50/70 px-3.5 py-2.5 text-xs leading-relaxed text-sky-800">
            Format angka Indonesia: gunakan titik untuk ribuan dan koma untuk desimal. Contoh qty <span class="font-semibold">2.000</span> atau <span class="font-semibold">1,5</span>; harga <span class="font-semibold">4.200</span>.
        </div>

        @error('items')<p class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $message }}</p>@enderror

        <div id="po-items" class="space-y-3">
            @foreach ($items as $index => $item)
                @php
                    $item = is_array($item) ? $item : [];
                    $quantityRaw = $item['quantity'] ?? '';
                    $unitPriceRaw = $item['unit_price'] ?? '';
                    $quantityNormalized = NumberInput::normalize($quantityRaw);
                    $unitPriceNormalized = NumberInput::normalize($unitPriceRaw);
                    $quantityNumeric = is_numeric($quantityNormalized) ? (float) $quantityNormalized : 0.0;
                    $unitPriceNumeric = is_numeric($unitPriceNormalized) ? (float) $unitPriceNormalized : 0.0;
                    $lineTotal = round(round($quantityNumeric, 3) * round($unitPriceNumeric, 6), 2);
                    $quantityDataValue = is_numeric($quantityNormalized) ? rtrim(rtrim(number_format((float) $quantityNormalized, 3, '.', ''), '0'), '.') : '';
                    $unitPriceDataValue = is_numeric($unitPriceNormalized) ? rtrim(rtrim(number_format((float) $unitPriceNormalized, 6, '.', ''), '0'), '.') : '';
                @endphp

                <div data-item-row class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Barang <span data-item-number>{{ $loop->iteration }}</span></p>
                        <button type="button" data-remove-item class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" /></svg>
                            Hapus baris
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,3.2fr)_minmax(0,1.1fr)_minmax(0,0.9fr)_minmax(0,1.5fr)_minmax(0,1.6fr)]">
                        <div class="col-span-2 sm:col-span-1">
                            <label for="item-{{ $index }}-description" data-label="description" class="mb-1 block text-xs font-medium text-slate-700">Jenis Barang <span class="text-rose-500">*</span></label>
                            <input id="item-{{ $index }}-description" name="items[{{ $index }}][description]" data-field="description" type="text" value="{{ old('items.'.$index.'.description', $item['description'] ?? '') }}" required placeholder="Contoh: Woven Geotextile 200 gsm" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 @error('items.'.$index.'.description') border-rose-400 @enderror">
                            @error('items.'.$index.'.description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="item-{{ $index }}-quantity" data-label="quantity" class="mb-1 block text-xs font-medium text-slate-700">Qty <span class="text-rose-500">*</span></label>
                            <input id="item-{{ $index }}-quantity" name="items[{{ $index }}][quantity]" data-field="quantity" data-number-input data-decimals="3" data-raw-value="{{ $quantityDataValue }}" type="text" inputmode="decimal" value="{{ $displayInput($quantityRaw, 3) }}" required placeholder="1.000" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 @error('items.'.$index.'.quantity') border-rose-400 @enderror">
                            @error('items.'.$index.'.quantity')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="item-{{ $index }}-unit" data-label="unit" class="mb-1 block text-xs font-medium text-slate-700">Unit <span class="text-rose-500">*</span></label>
                            <input id="item-{{ $index }}-unit" name="items[{{ $index }}][unit]" data-field="unit" type="text" list="po-unit-options" value="{{ old('items.'.$index.'.unit', $item['unit'] ?? '') }}" required placeholder="m2" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 @error('items.'.$index.'.unit') border-rose-400 @enderror">
                            @error('items.'.$index.'.unit')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="item-{{ $index }}-unit_price" data-label="unit_price" class="mb-1 block text-xs font-medium text-slate-700">Harga (Rp) <span class="text-rose-500">*</span></label>
                            <input id="item-{{ $index }}-unit_price" name="items[{{ $index }}][unit_price]" data-field="unit_price" data-number-input data-decimals="2" data-raw-value="{{ $unitPriceDataValue }}" type="text" inputmode="decimal" value="{{ $displayInput($unitPriceRaw, 2) }}" required placeholder="4.200" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15 @error('items.'.$index.'.unit_price') border-rose-400 @enderror">
                            @error('items.'.$index.'.unit_price')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <span class="mb-1 block text-xs font-medium text-slate-700">Jumlah</span>
                            <output data-line-total class="flex min-h-[38px] w-full items-center justify-end rounded-lg border border-slate-200 bg-white px-3 py-2 text-right text-sm font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($lineTotal) }}</output>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <datalist id="po-unit-options">
            <option value="m2"></option>
            <option value="roll"></option>
            <option value="pcs"></option>
            <option value="lembar"></option>
            <option value="meter"></option>
            <option value="kg"></option>
            <option value="box"></option>
        </datalist>

        <button type="button" id="add-po-item-button" class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-emerald-400 hover:bg-emerald-50 hover:text-emerald-700">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
            Tambah Baris Barang
        </button>

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="text-xs leading-relaxed text-slate-500">
                    <p class="font-semibold text-slate-700">Ringkasan Perhitungan</p>
                    <p class="mt-1.5">DPP PPN dihitung 11/12 dari subtotal, lalu PPN dihitung sesuai tarif yang diisi.</p>
                    <p class="mt-2">Total PO masuk akan disalin otomatis saat Anda membuat PI atau Invoice dari PO masuk ini.</p>
                </div>
                <dl class="space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">Subtotal</dt>
                        <dd id="po-summary-subtotal" class="font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($initialSubtotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">DPP PPN</dt>
                        <dd id="po-summary-dpp" class="font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($initialDpp) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt id="po-summary-ppn-label" class="text-slate-600">PPN {{ NumberInput::format($ppnRateNumeric, 2) }}%</dt>
                        <dd id="po-summary-ppn" class="font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($initialPpn) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-2.5">
                        <dt class="text-base font-semibold text-slate-900">Total PO Masuk</dt>
                        <dd id="po-summary-total" class="text-base font-bold tabular-nums text-emerald-700">Rp {{ NumberInput::rupiah($initialTotal) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    {{-- Pajak & penandatangan --}}
    <section class="space-y-4 border-t border-slate-100 pt-6">
        <div class="grid gap-5 sm:grid-cols-6">
            <div class="sm:col-span-2">
                <label for="ppn_rate" class="mb-1.5 block text-sm font-medium text-slate-800">Tarif PPN <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <input id="ppn_rate" name="ppn_rate" type="text" inputmode="decimal" value="{{ $ppnRateDisplay }}" required placeholder="12" autocomplete="off" class="{{ $inputClass }} pr-9 text-right tabular-nums @error('ppn_rate') border-rose-400 @enderror">
                    <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm font-medium text-slate-400">%</span>
                </div>
                @error('ppn_rate')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-4">
                <label for="signer_name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Penandatangan</label>
                <input id="signer_name" name="signer_name" type="text" value="{{ old('signer_name', $purchaseOrder->signer_name ?? 'CHEN DAXI') }}" placeholder="CHEN DAXI" class="{{ $inputClass }} @error('signer_name') border-rose-400 @enderror">
                @error('signer_name')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-6">
                <label for="notes" class="mb-1.5 block text-sm font-medium text-slate-800">Catatan PO Masuk <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="notes" name="notes" rows="2" placeholder="Catatan tambahan mengenai PO masuk ini" class="{{ $inputClass }} @error('notes') border-rose-400 @enderror">{{ old('notes', $purchaseOrder->notes ?? '') }}</textarea>
                @error('notes')<p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ $isEdit ? route('purchase-orders.show', $purchaseOrder) : route('invoices.index', ['tab' => 'po']) }}" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 sm:py-2.5">Batal</a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700 sm:py-2.5" data-loading-text="Menyimpan...">
            <span data-button-label>{{ $isEdit ? 'Simpan Perubahan PO Masuk' : 'Simpan & Lihat PO Masuk' }}</span>
        </button>
    </div>
</form>

<template id="po-item-template">
    <div data-item-row class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
        <div class="mb-3 flex items-center justify-between gap-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Barang <span data-item-number>1</span></p>
            <button type="button" data-remove-item class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" /></svg>
                Hapus baris
            </button>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,3.2fr)_minmax(0,1.1fr)_minmax(0,0.9fr)_minmax(0,1.5fr)_minmax(0,1.6fr)]">
            <div class="col-span-2 sm:col-span-1">
                <label for="item-__INDEX__-description" data-label="description" class="mb-1 block text-xs font-medium text-slate-700">Jenis Barang <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-description" name="items[__INDEX__][description]" data-field="description" type="text" required placeholder="Contoh: Woven Geotextile 200 gsm" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div>
                <label for="item-__INDEX__-quantity" data-label="quantity" class="mb-1 block text-xs font-medium text-slate-700">Qty <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-quantity" name="items[__INDEX__][quantity]" data-field="quantity" data-number-input data-decimals="3" type="text" inputmode="decimal" required placeholder="1.000" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div>
                <label for="item-__INDEX__-unit" data-label="unit" class="mb-1 block text-xs font-medium text-slate-700">Unit <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-unit" name="items[__INDEX__][unit]" data-field="unit" type="text" list="po-unit-options" required placeholder="m2" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div>
                <label for="item-__INDEX__-unit_price" data-label="unit_price" class="mb-1 block text-xs font-medium text-slate-700">Harga (Rp) <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-unit_price" name="items[__INDEX__][unit_price]" data-field="unit_price" data-number-input data-decimals="2" type="text" inputmode="decimal" required placeholder="4.200" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div>
                <span class="mb-1 block text-xs font-medium text-slate-700">Jumlah</span>
                <output data-line-total class="flex min-h-[38px] w-full items-center justify-end rounded-lg border border-slate-200 bg-white px-3 py-2 text-right text-sm font-semibold tabular-nums text-slate-900">Rp 0</output>
            </div>
        </div>
    </div>
</template>

<script>
    (function () {
        const form = document.getElementById('po-form');

        if (!form) {
            return;
        }

        const itemsContainer = document.getElementById('po-items');
        const template = document.getElementById('po-item-template');
        const addButton = document.getElementById('add-po-item-button');
        const ppnInput = document.getElementById('ppn_rate');
        const customerSelect = document.getElementById('customer_id');
        const customerName = document.getElementById('customer_name');
        const customerNpwp = document.getElementById('customer_npwp');
        const customerAddress = document.getElementById('customer_address');
        const currencyFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
        const quantityFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });

        function parseNumber(value) {
            let raw = String(value ?? '').trim().replace(/\s+/g, '');
            if (raw === '') return NaN;
            raw = raw.replace(/^rp\.?/i, '');
            if (raw.includes(',')) {
                raw = raw.replace(/\./g, '').replace(',', '.');
            } else if (/^-?\d{1,3}(\.\d{3})+$/.test(raw)) {
                raw = raw.replace(/\./g, '');
            }
            const parsed = Number(raw);
            return Number.isFinite(parsed) ? parsed : NaN;
        }

        function round2(value) {
            return Math.round((value + Number.EPSILON) * 100) / 100;
        }

        function round3(value) {
            return Math.round((value + Number.EPSILON) * 1000) / 1000;
        }

        function safeNumber(value) {
            return Number.isFinite(value) ? value : 0;
        }

        function setText(id, text) {
            const element = document.getElementById(id);
            if (element) element.textContent = text;
        }

        function fieldValue(row, field) {
            const input = row.querySelector('[data-field="' + field + '"]');
            if (!input) return 0;
            if (input.dataset.rawValue !== undefined && input.dataset.rawValue !== '') {
                const rawValue = Number(input.dataset.rawValue);
                if (Number.isFinite(rawValue)) return rawValue;
            }
            return safeNumber(parseNumber(input.value));
        }

        function updateRowTotal(row) {
            const quantity = round3(fieldValue(row, 'quantity'));
            const unitPrice = fieldValue(row, 'unit_price');
            const lineTotal = round2(quantity * unitPrice);
            const output = row.querySelector('[data-line-total]');
            if (output) output.textContent = 'Rp ' + currencyFormatter.format(lineTotal);
            return lineTotal;
        }

        function updateTotals() {
            let subtotal = 0;
            itemsContainer.querySelectorAll('[data-item-row]').forEach(function (row) {
                subtotal += updateRowTotal(row);
            });

            subtotal = round2(subtotal);
            const rate = ppnInput ? safeNumber(parseNumber(ppnInput.value)) : 0;
            const dpp = round2(subtotal * 11 / 12);
            const ppn = round2(dpp * rate / 100);
            const total = round2(subtotal + ppn);

            setText('po-summary-subtotal', 'Rp ' + currencyFormatter.format(subtotal));
            setText('po-summary-dpp', 'Rp ' + currencyFormatter.format(dpp));
            setText('po-summary-ppn-label', 'PPN ' + currencyFormatter.format(rate) + '%');
            setText('po-summary-ppn', 'Rp ' + currencyFormatter.format(ppn));
            setText('po-summary-total', 'Rp ' + currencyFormatter.format(total));
        }

        function updateRemoveButtons() {
            const rows = itemsContainer.querySelectorAll('[data-item-row]');
            rows.forEach(function (row) {
                const button = row.querySelector('[data-remove-item]');
                if (!button) return;
                const disabled = rows.length <= 1;
                button.disabled = disabled;
                button.classList.toggle('opacity-40', disabled);
                button.classList.toggle('cursor-not-allowed', disabled);
            });
        }

        function reindexRows() {
            const rows = Array.from(itemsContainer.querySelectorAll('[data-item-row]'));
            rows.forEach(function (row, index) {
                const number = row.querySelector('[data-item-number]');
                if (number) number.textContent = String(index + 1);
                row.querySelectorAll('[data-field]').forEach(function (input) {
                    const field = input.dataset.field;
                    const id = 'item-' + index + '-' + field;
                    input.id = id;
                    input.name = 'items[' + index + '][' + field + ']';
                    const label = row.querySelector('label[data-label="' + field + '"]');
                    if (label) label.htmlFor = id;
                });
            });
            updateRemoveButtons();
        }

        function addRow() {
            if (!template) return;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, '0').trim();
            const row = wrapper.firstElementChild;
            if (!row) return;
            itemsContainer.appendChild(row);
            reindexRows();
            updateTotals();
            const firstInput = row.querySelector('[data-field="description"]');
            if (firstInput) firstInput.focus();
        }

        if (addButton) addButton.addEventListener('click', addRow);

        itemsContainer.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-item]');
            if (!button) return;
            const rows = itemsContainer.querySelectorAll('[data-item-row]');
            if (rows.length <= 1) return;
            const row = button.closest('[data-item-row]');
            if (row) row.remove();
            reindexRows();
            updateTotals();
        });

        itemsContainer.addEventListener('input', function (event) {
            const input = event.target;
            if (input instanceof HTMLInputElement && input.matches('[data-number-input]')) {
                const parsed = parseNumber(input.value);
                input.dataset.rawValue = Number.isFinite(parsed) ? String(parsed) : '';
                updateTotals();
            }
        });

        form.addEventListener('submit', function () {
            itemsContainer.querySelectorAll('[data-number-input]').forEach(function (input) {
                if (input instanceof HTMLInputElement && input.dataset.rawValue !== undefined && input.dataset.rawValue !== '') {
                    input.value = input.dataset.rawValue.replace('.', ',');
                }
            });
        });

        itemsContainer.addEventListener('focusout', function (event) {
            const input = event.target;
            if (!(input instanceof HTMLInputElement) || !input.matches('[data-number-input]')) return;
            const parsed = parseNumber(input.value);
            if (Number.isFinite(parsed)) {
                const decimals = parseInt(input.dataset.decimals || '2', 10);
                input.value = (decimals === 3 ? quantityFormatter : currencyFormatter).format(parsed);
            }
            updateTotals();
        });

        if (ppnInput) {
            ppnInput.addEventListener('input', updateTotals);
            ppnInput.addEventListener('focusout', function () {
                const parsed = parseNumber(ppnInput.value);
                if (Number.isFinite(parsed)) ppnInput.value = currencyFormatter.format(parsed);
                updateTotals();
            });
        }

        if (customerSelect) {
            customerSelect.addEventListener('change', function () {
                const option = customerSelect.selectedOptions[0];
                if (!option || !option.value) return;
                if (customerName && option.dataset.name !== undefined) customerName.value = option.dataset.name;
                if (customerNpwp && option.dataset.npwp !== undefined) customerNpwp.value = option.dataset.npwp;
                if (customerAddress && option.dataset.address !== undefined) customerAddress.value = option.dataset.address;
            });
        }

        updateRemoveButtons();
        updateTotals();
    })();
</script>
