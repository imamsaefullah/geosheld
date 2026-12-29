@php
    use App\Support\NumberInput;

    $isEdit = isset($invoice);
    $action = $isEdit ? route('invoices.update', $invoice) : route('invoices.store');
    $prefill = $prefill ?? [];
    $proformaInvoice = $proformaInvoice ?? null;
    $piInvoiceType = $piInvoiceType ?? null;

    $proformaInvoiceIdValue = old('proforma_invoice_id', $invoice->proforma_invoice_id ?? ($prefill['proforma_invoice_id'] ?? ''));
    $invoiceTypeValue = old('invoice_type', $invoice->invoice_type ?? ($prefill['invoice_type'] ?? \App\Models\Invoice::TYPE_FULL));
    $lockedByPi = $proformaInvoiceIdValue !== '' && $proformaInvoiceIdValue !== null;
    $isPiTerm = in_array($invoiceTypeValue, [\App\Models\Invoice::TYPE_DP, \App\Models\Invoice::TYPE_SETTLEMENT], true);
    $piReferenceLabel = $proformaInvoice?->pi_no ?? ($prefill['pi_no'] ?? '');
    $purchaseOrderIdValue = old('purchase_order_id', $invoice->purchase_order_id ?? ($prefill['purchase_order_id'] ?? ''));
    $purchaseOrderNoValue = old('po_no', $invoice->po_no ?? ($prefill['po_no'] ?? ''));

    $defaultItems = $isEdit
        ? $invoice->items->map(fn ($item) => [
            'description' => $item->description,
            'quantity' => (float) $item->quantity,
            'unit' => $item->unit,
            'unit_price' => (float) $item->unit_price,
            'stock_movement_id' => $item->stock_movement_id,
            'base_quantity' => $item->base_quantity !== null ? (float) $item->base_quantity : null,
            'base_unit' => $item->base_unit,
            'conversion_unit' => $item->conversion_unit,
            'conversion_factor' => $item->conversion_factor !== null ? (float) $item->conversion_factor : null,
        ])->all()
        : ($prefill['items'] ?? []);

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

    $selectedCustomerId = (string) old('customer_id', $invoice->customer_id ?? $prefill['customer_id'] ?? '');
    $invoiceNoValue = old('invoice_no', $invoice->invoice_no ?? '');
    $invoiceDateValue = old('invoice_date', $isEdit ? $invoice->invoice_date->format('Y-m-d') : ($prefill['invoice_date'] ?? now()->toDateString()));
    $deliveryNoteValue = old('delivery_note_no', $invoice->delivery_note_no ?? $prefill['delivery_note_no'] ?? '');
    $customerNameValue = old('customer_name', $invoice->customer_name ?? $prefill['customer_name'] ?? '');
    $customerNpwpValue = old('customer_npwp', $invoice->customer_npwp ?? $prefill['customer_npwp'] ?? '');
    $customerAddressValue = old('customer_address', $invoice->customer_address ?? $prefill['customer_address'] ?? '');

    $ppnRateRaw = old('ppn_rate', $invoice->ppn_rate ?? 12);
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

    $bankOptions = \App\Models\Invoice::BANKS;
    $selectedBank = (string) old('bank_code', $invoice->bank_code ?? \App\Models\Invoice::DEFAULT_BANK);

    $inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15';
@endphp

<form id="invoice-form" method="POST" action="{{ $action }}" class="space-y-6" data-submit-guard data-loading-text="Menyimpan...">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif
    @if ($lockedByPi)
        <input type="hidden" name="proforma_invoice_id" value="{{ $proformaInvoiceIdValue }}">
        <input type="hidden" name="invoice_type" value="{{ $invoiceTypeValue }}">
    @endif
    @if ($purchaseOrderIdValue !== '' && $purchaseOrderIdValue !== null)
        <input type="hidden" name="purchase_order_id" value="{{ $purchaseOrderIdValue }}">
    @endif

    @if (! $lockedByPi && $purchaseOrderIdValue !== '' && $purchaseOrderIdValue !== null)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs leading-relaxed text-emerald-900">
            <p class="font-semibold">Invoice dibuat dari PO Masuk {{ $purchaseOrderNoValue }}</p>
            <p class="mt-0.5 text-emerald-800">Customer, barang, dan tarif pajak sudah disalin dari PO masuk. Anda tetap dapat menyesuaikan data sebelum invoice disimpan.</p>
        </div>
    @endif

    @if ($lockedByPi)
        <div class="rounded-xl border border-violet-200 bg-violet-50 px-4 py-3 text-xs leading-relaxed text-violet-900">
            <p class="font-semibold">
                Invoice dari PI {{ $piReferenceLabel }}
                &mdash;
                {{ $invoiceTypeValue === \App\Models\Invoice::TYPE_DP
                    ? 'Invoice DP'
                    : ($invoiceTypeValue === \App\Models\Invoice::TYPE_SETTLEMENT ? 'Invoice Pelunasan' : 'Invoice Penuh') }}
            </p>
            <p class="mt-0.5 text-violet-800">
                Customer, barang, tarif pajak, dan nominal mengikuti PI. Data hanya dapat diubah melalui menu PI sebelum dokumen diterbitkan.
                Nomor invoice dan tanggal invoice tetap dapat diisi/diubah di sini.
            </p>
        </div>
    @endif

    @error('invoice_type')
        <p class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $message }}</p>
    @enderror

    {{-- 1. Informasi invoice & customer --}}
    <section class="space-y-4">
        <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M7 3h7l4 4v14H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                    <path d="M14 3v4h4M9 12h6M9 16h4" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-slate-900">Informasi Invoice</h2>
                <p class="mt-0.5 text-sm text-slate-500">Data customer disimpan sebagai salinan di invoice, jadi tetap aman meskipun master customer berubah.</p>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-6">
            <div class="sm:col-span-3">
                <label for="invoice_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. Invoice <span class="font-normal text-slate-400">(opsional)</span></label>
                <input
                    id="invoice_no"
                    name="invoice_no"
                    type="text"
                    value="{{ $invoiceNoValue }}"
                    placeholder="{{ $isEdit ? '' : $nextInvoiceNo }}"
                    autocomplete="off"
                    class="{{ $inputClass }} font-mono @error('invoice_no') border-rose-400 @enderror"
                >
                <p class="mt-1.5 text-xs text-slate-500">
                    @if ($isEdit)
                        Kosongkan untuk mempertahankan nomor saat ini.
                    @else
                        Kosongkan untuk penomoran otomatis. Nomor berikutnya:
                        <span class="font-mono font-semibold text-slate-700">{{ $nextInvoiceNo }}</span>
                    @endif
                </p>
                @error('invoice_no')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-3">
                <label for="invoice_date" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Invoice <span class="text-rose-500">*</span></label>
                <input
                    id="invoice_date"
                    name="invoice_date"
                    type="date"
                    value="{{ $invoiceDateValue }}"
                    required
                    class="{{ $inputClass }} tabular-nums @error('invoice_date') border-rose-400 @enderror"
                >
                @error('invoice_date')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-6">
                <label for="customer_id" class="mb-1.5 block text-sm font-medium text-slate-800">Pilih Customer <span class="font-normal text-slate-400">(opsional)</span></label>
                <select
                    id="customer_id"
                    name="customer_id"
                    @disabled($lockedByPi)
                    class="{{ $inputClass }} @error('customer_id') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                >
                    <option value="">—Isi manual / pilih dari master customer —/option>
                    @foreach ($customers as $customer)
                        <option
                            value="{{ $customer->id }}"
                            data-name="{{ $customer->name }}"
                            data-npwp="{{ $customer->npwp }}"
                            data-address="{{ $customer->address }}"
                            @selected($selectedCustomerId === (string) $customer->id)
                        >{{ $customer->name }} —{{ $customer->npwp }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-500">Memilih customer akan mengisi otomatis nama, NPWP, dan alamat di bawah. Semua tetap bisa diubah manual.</p>
                @error('customer_id')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-4">
                <label for="customer_name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Customer <span class="text-rose-500">*</span></label>
                <input
                    id="customer_name"
                    name="customer_name"
                    type="text"
                    value="{{ $customerNameValue }}"
                    required
                    @readonly($lockedByPi)
                    placeholder="Contoh: PT. DAPENG MAOYI INDONESIA"
                    class="{{ $inputClass }} @error('customer_name') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                >
                @error('customer_name')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="customer_npwp" class="mb-1.5 block text-sm font-medium text-slate-800">NPWP Customer</label>
                <input
                    id="customer_npwp"
                    name="customer_npwp"
                    type="text"
                    value="{{ $customerNpwpValue }}"
                    @readonly($lockedByPi)
                    placeholder="50.616.812.9-451.000"
                    class="{{ $inputClass }} font-mono tabular-nums @error('customer_npwp') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                >
                @error('customer_npwp')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-6">
                <label for="customer_address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Customer</label>
                <textarea
                    id="customer_address"
                    name="customer_address"
                    rows="3"
                    placeholder="Alamat lengkap customer"
                    @readonly($lockedByPi)
                    class="{{ $inputClass }} @error('customer_address') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                >{{ $customerAddressValue }}</textarea>
                @error('customer_address')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    {{-- 2. Referensi & pajak --}}
    <section class="space-y-4 border-t border-slate-100 pt-6">
        <div class="flex items-start gap-3">
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h10" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-slate-900">Referensi &amp; Pajak</h2>
                <p class="mt-0.5 text-sm text-slate-500">Nomor PO, PI, surat jalan, serta tarif PPN yang tercantum di invoice.</p>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="po_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. PO</label>
                <input id="po_no" name="po_no" type="text" value="{{ old('po_no', $invoice->po_no ?? ($prefill['po_no'] ?? '')) }}" @readonly($lockedByPi) placeholder="Opsional" class="{{ $inputClass }} @error('po_no') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}">
                @error('po_no')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="pi_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. PI</label>
                <input id="pi_no" name="pi_no" type="text" value="{{ old('pi_no', $invoice->pi_no ?? ($prefill['pi_no'] ?? '')) }}" @readonly($lockedByPi) placeholder="Opsional" class="{{ $inputClass }} @error('pi_no') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}">
                @error('pi_no')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="delivery_note_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. Surat Jalan</label>
                <input id="delivery_note_no" name="delivery_note_no" type="text" value="{{ $deliveryNoteValue }}" placeholder="Opsional / otomatis dari referensi" class="{{ $inputClass }} @error('delivery_note_no') border-rose-400 @enderror">
                @error('delivery_note_no')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="ppn_rate" class="mb-1.5 block text-sm font-medium text-slate-800">Tarif PPN <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <input
                        id="ppn_rate"
                        name="ppn_rate"
                        type="text"
                        inputmode="decimal"
                        value="{{ $ppnRateDisplay }}"
                        required
                        @readonly($lockedByPi)
                        placeholder="12"
                        autocomplete="off"
                        class="{{ $inputClass }} pr-9 text-right tabular-nums @error('ppn_rate') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                    >
                    <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-sm font-medium text-slate-400">%</span>
                </div>
                @error('ppn_rate')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="sm:col-span-2 lg:col-span-3">
                <div class="flex h-full items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3">
                    <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-white text-emerald-600 shadow-sm">
                        <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="2" y="6" width="20" height="12" rx="2" />
                            <circle cx="12" cy="12" r="2.5" />
                            <path d="M6 12h.01M18 12h.01" />
                        </svg>
                    </span>
                    <p class="text-xs leading-relaxed text-emerald-900">
                        <span class="font-semibold">Status pembayaran dihitung otomatis.</span>
                        Catat pembayaran di menu <span class="font-semibold">Pembayaran</span>, lalu alokasikan ke invoice ini. Status akan menjadi Belum Bayar, Dibayar Sebagian, atau Lunas sesuai total alokasi.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Detail barang --}}
    <section class="space-y-4 border-t border-slate-100 pt-6">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                        <path d="m3 8 9 5 9-5M12 13v8" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Detail Barang</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Isi jenis barang, qty, satuan, dan harga. Jumlah tiap baris serta total dihitung otomatis.</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-sky-100 bg-sky-50/70 px-3.5 py-3 text-xs leading-relaxed text-sky-800">
            Format angka Indonesia: gunakan titik untuk ribuan dan koma untuk desimal. Contoh qty <span class="font-semibold">2.000</span> atau <span class="font-semibold">1,5</span>; harga <span class="font-semibold">4.200</span> atau <span class="font-semibold">4.200,50</span>.
        </div>

        @error('items')
            <p class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $message }}</p>
        @enderror

        <div id="invoice-items" class="space-y-3">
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
                    $stockMovementId = $item['stock_movement_id'] ?? '';
                    $baseQuantityRaw = $item['base_quantity'] ?? '';
                    $baseUnit = (string) ($item['base_unit'] ?? '');
                    $conversionUnit = (string) ($item['conversion_unit'] ?? '');
                    $conversionFactorRaw = $item['conversion_factor'] ?? '';
                    $hasConversion = $stockMovementId !== '' && $stockMovementId !== null
                        && is_numeric($baseQuantityRaw) && (float) $baseQuantityRaw > 0
                        && $baseUnit !== '' && $conversionUnit !== ''
                        && is_numeric($conversionFactorRaw) && (float) $conversionFactorRaw > 0;
                    $isConvertedMode = $hasConversion && strcasecmp((string) ($item['unit'] ?? ''), $baseUnit) !== 0;
                    $baseQuantityFormatted = $hasConversion ? NumberInput::format((string) $baseQuantityRaw, 3) : '';
                    $convertedQuantityFormatted = $hasConversion
                        ? NumberInput::format((string) round((float) $baseQuantityRaw * (float) $conversionFactorRaw, 3), 3)
                        : '';
                    $conversionFactorFormatted = $hasConversion ? NumberInput::format((string) $conversionFactorRaw, 3) : '';
                    // Nilai untuk atribut data/hidden harus format numerik standar (titik desimal),
                    // bukan format ribuan Indonesia, agar tidak salah dibaca JavaScript / NumberInput.
                    $baseQuantityValue = is_numeric($baseQuantityRaw) ? (string) (float) $baseQuantityRaw : '';
                    $conversionFactorValue = is_numeric($conversionFactorRaw) ? (string) (float) $conversionFactorRaw : '';
                @endphp

                <div
                    data-item-row
                    @if ($hasConversion)
                        data-base-quantity="{{ $baseQuantityValue }}"
                        data-base-unit="{{ $baseUnit }}"
                        data-conversion-unit="{{ $conversionUnit }}"
                        data-conversion-factor="{{ $conversionFactorValue }}"
                    @endif
                    class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5"
                >
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Barang <span data-item-number>{{ $loop->iteration }}</span></p>
                        @if (! $lockedByPi)
                        <button type="button" data-remove-item class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" />
                            </svg>
                            Hapus baris
                        </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,3.2fr)_minmax(0,1.1fr)_minmax(0,0.9fr)_minmax(0,1.5fr)_minmax(0,1.6fr)]">
                        <div class="col-span-2 sm:col-span-1">
                            <label for="item-{{ $index }}-description" data-label="description" class="mb-1 block text-xs font-medium text-slate-700">Jenis Barang <span class="text-rose-500">*</span></label>
                            <input
                                id="item-{{ $index }}-description"
                                name="items[{{ $index }}][description]"
                                data-field="description"
                                type="text"
                                value="{{ old('items.'.$index.'.description', $item['description'] ?? '') }}"
                                required
                                @readonly($lockedByPi)
                                placeholder="Contoh: Geotextile Non Woven 150g"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('items.'.$index.'.description') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                            >
                            @error('items.'.$index.'.description')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="item-{{ $index }}-quantity" data-label="quantity" class="mb-1 block text-xs font-medium text-slate-700">Qty <span class="text-rose-500">*</span></label>
                            <input
                                id="item-{{ $index }}-quantity"
                                name="items[{{ $index }}][quantity]"
                                data-field="quantity"
                                data-number-input
                                data-decimals="3"
                                data-raw-value="{{ $quantityDataValue }}"
                                type="text"
                                inputmode="decimal"
                                value="{{ $displayInput($quantityRaw, 3) }}"
                                required
                                @readonly($lockedByPi)
                                placeholder="1.000"
                                autocomplete="off"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('items.'.$index.'.quantity') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                            >
                            @error('items.'.$index.'.quantity')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="item-{{ $index }}-unit" data-label="unit" class="mb-1 block text-xs font-medium text-slate-700">Unit <span class="text-rose-500">*</span></label>
                            <input
                                id="item-{{ $index }}-unit"
                                name="items[{{ $index }}][unit]"
                                data-field="unit"
                                type="text"
                                list="invoice-unit-options"
                                value="{{ old('items.'.$index.'.unit', $item['unit'] ?? '') }}"
                                required
                                @readonly($lockedByPi)
                                placeholder="m2"
                                autocomplete="off"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('items.'.$index.'.unit') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                            >
                            @error('items.'.$index.'.unit')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="item-{{ $index }}-unit_price" data-label="unit_price" class="mb-1 block text-xs font-medium text-slate-700">Harga (Rp) <span class="text-rose-500">*</span></label>
                            <input
                                id="item-{{ $index }}-unit_price"
                                name="items[{{ $index }}][unit_price]"
                                data-field="unit_price"
                                data-number-input
                                data-decimals="2"
                                data-raw-value="{{ $unitPriceDataValue }}"
                                type="text"
                                inputmode="decimal"
                                value="{{ $displayInput($unitPriceRaw, 2) }}"
                                required
                                @readonly($lockedByPi)
                                placeholder="4.200"
                                autocomplete="off"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('items.'.$index.'.unit_price') border-rose-400 @enderror {{ $lockedByPi ? 'cursor-not-allowed bg-slate-100' : '' }}"
                            >
                            @error('items.'.$index.'.unit_price')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <span class="mb-1 block text-xs font-medium text-slate-700">Jumlah</span>
                            <output data-line-total class="flex min-h-[38px] w-full items-center justify-end rounded-lg border border-slate-200 bg-white px-3 py-2 text-right text-sm font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($lineTotal) }}</output>
                        </div>
                    </div>

                    @if ($stockMovementId !== '' && $stockMovementId !== null)
                        <input type="hidden" data-field="stock_movement_id" name="items[{{ $index }}][stock_movement_id]" value="{{ $stockMovementId }}">
                        <input type="hidden" data-field="base_quantity" name="items[{{ $index }}][base_quantity]" value="{{ $baseQuantityValue }}">
                        <input type="hidden" data-field="base_unit" name="items[{{ $index }}][base_unit]" value="{{ $baseUnit }}">
                        <input type="hidden" data-field="conversion_unit" name="items[{{ $index }}][conversion_unit]" value="{{ $conversionUnit }}">
                        <input type="hidden" data-field="conversion_factor" name="items[{{ $index }}][conversion_factor]" value="{{ $conversionFactorValue }}">
                    @endif

                    @if ($hasConversion)
                        <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-sky-100 bg-sky-50/70 px-3 py-2 text-xs text-sky-900">
                            <label for="item-{{ $index }}-unit-mode" class="font-semibold">Satuan jual</label>
                            <select
                                id="item-{{ $index }}-unit-mode"
                                data-unit-mode
                                class="rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-800 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-2 focus:ring-sky-500/20"
                            >
                                <option value="base" @selected(! $isConvertedMode)>{{ $baseUnit }} (satuan stok)</option>
                                <option value="converted" @selected($isConvertedMode)>{{ $conversionUnit }} (konversi)</option>
                            </select>
                            <span data-conversion-hint class="text-sky-700">
                                Dikirim: <span class="font-semibold">{{ $baseQuantityFormatted }} {{ $baseUnit }}</span>
                                = <span class="font-semibold">{{ $convertedQuantityFormatted }} {{ $conversionUnit }}</span>
                                (1 {{ $baseUnit }} = {{ $conversionFactorFormatted }} {{ $conversionUnit }})
                            </span>
                            <span class="text-sky-600">Harga diisi sesuai satuan jual yang dipilih.</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <datalist id="invoice-unit-options">
            <option value="m2"></option>
            <option value="pcs"></option>
            <option value="roll"></option>
            <option value="lembar"></option>
            <option value="kg"></option>
            <option value="box"></option>
            <option value="pack"></option>
            <option value="liter"></option>
            <option value="meter"></option>
        </datalist>

        @if (! $lockedByPi)
            <button type="button" id="add-item-button" class="flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:border-sky-400 hover:bg-sky-50 hover:text-sky-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Tambah Baris Barang
            </button>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="text-xs leading-relaxed text-slate-500">
                    <p class="font-semibold text-slate-700">Ringkasan Perhitungan</p>
                    <p class="mt-1.5">Subtotal adalah jumlah seluruh baris barang. DPP PPN = 11/12 &times; subtotal, PPN = tarif PPN &times; DPP, lalu total = subtotal + PPN.</p>
                    <p class="mt-2">Terbilang dalam Bahasa Indonesia akan otomatis tercantum pada invoice setelah disimpan.</p>
                </div>

                <dl class="space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">Subtotal</dt>
                        <dd id="summary-subtotal" class="font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($initialSubtotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt class="text-slate-600">DPP PPN</dt>
                        <dd id="summary-dpp" class="font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($initialDpp) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <dt id="summary-ppn-label" class="text-slate-600">PPN {{ NumberInput::format($ppnRateNumeric, 2) }}%</dt>
                        <dd id="summary-ppn" class="font-semibold tabular-nums text-slate-900">Rp {{ NumberInput::rupiah($initialPpn) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 border-t border-slate-200 pt-2.5">
                        <dt class="text-base font-semibold text-slate-900">Total</dt>
                        <dd id="summary-total" class="text-base font-bold tabular-nums text-sky-700">Rp {{ NumberInput::rupiah($initialTotal) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    {{-- 4. Rekening penerimaan & penandatangan --}}
    <section class="space-y-4 border-t border-slate-100 pt-6">
        <div class="grid gap-5 sm:grid-cols-6">
            <div class="sm:col-span-2">
                <label for="bank_code" class="mb-1.5 block text-sm font-medium text-slate-800">Rekening Penerimaan</label>
                <select
                    id="bank_code"
                    name="bank_code"
                    class="{{ $inputClass }} @error('bank_code') border-rose-400 @enderror"
                >
                    @foreach ($bankOptions as $code => $bank)
                        <option value="{{ $code }}" @selected($selectedBank === $code)>{{ $bank['bank'] }} &mdash; {{ $bank['account_no'] }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-500">Rekening yang tercetak di sebelah kiri tanda tangan pada invoice.</p>
                @error('bank_code')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-4">
                <label for="signer_name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Penandatangan</label>
                <input
                    id="signer_name"
                    name="signer_name"
                    type="text"
                    value="{{ old('signer_name', $invoice->signer_name ?? 'CHEN DAXI') }}"
                    placeholder="CHEN DAXI"
                    class="{{ $inputClass }} @error('signer_name') border-rose-400 @enderror"
                >
                <p class="mt-1.5 text-xs text-slate-500">Nama yang tercetak di bawah &ldquo;Hormat Kami,&rdquo;. Kosongkan untuk memakai <span class="font-semibold text-slate-700">CHEN DAXI</span>.</p>
                @error('signer_name')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ $isEdit ? route('invoices.show', $invoice) : route('invoices.index') }}" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 sm:py-2.5">
            Batal
        </a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 sm:py-2.5" data-loading-text="Menyimpan...">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                <path d="M17 21v-8H7v8M7 3v5h8" />
            </svg>
            <span data-button-label>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan & Lihat Invoice' }}</span>
        </button>
    </div>
</form>

<template id="invoice-item-template">
    <div data-item-row class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
        <div class="mb-3 flex items-center justify-between gap-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Barang <span data-item-number>1</span></p>
            <button type="button" data-remove-item class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" />
                </svg>
                Hapus baris
            </button>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-[minmax(0,3.2fr)_minmax(0,1.1fr)_minmax(0,0.9fr)_minmax(0,1.5fr)_minmax(0,1.6fr)]">
            <div class="col-span-2 sm:col-span-1">
                <label for="item-__INDEX__-description" data-label="description" class="mb-1 block text-xs font-medium text-slate-700">Jenis Barang <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-description" name="items[__INDEX__][description]" data-field="description" type="text" required placeholder="Contoh: Geotextile Non Woven 150g" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>

            <div>
                <label for="item-__INDEX__-quantity" data-label="quantity" class="mb-1 block text-xs font-medium text-slate-700">Qty <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-quantity" name="items[__INDEX__][quantity]" data-field="quantity" data-number-input data-decimals="3" type="text" inputmode="decimal" required placeholder="1.000" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>

            <div>
                <label for="item-__INDEX__-unit" data-label="unit" class="mb-1 block text-xs font-medium text-slate-700">Unit <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-unit" name="items[__INDEX__][unit]" data-field="unit" type="text" list="invoice-unit-options" required placeholder="m2" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
            </div>

            <div>
                <label for="item-__INDEX__-unit_price" data-label="unit_price" class="mb-1 block text-xs font-medium text-slate-700">Harga (Rp) <span class="text-rose-500">*</span></label>
                <input id="item-__INDEX__-unit_price" name="items[__INDEX__][unit_price]" data-field="unit_price" data-number-input data-decimals="2" type="text" inputmode="decimal" required placeholder="4.200" autocomplete="off" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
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
        const form = document.getElementById('invoice-form');

        if (!form) {
            return;
        }

        const itemsContainer = document.getElementById('invoice-items');
        const template = document.getElementById('invoice-item-template');
        const addButton = document.getElementById('add-item-button');
        const ppnInput = document.getElementById('ppn_rate');
        const customerSelect = document.getElementById('customer_id');
        const customerName = document.getElementById('customer_name');
        const customerNpwp = document.getElementById('customer_npwp');
        const customerAddress = document.getElementById('customer_address');
        const currencyFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
        const quantityFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 });

        if (!itemsContainer) {
            return;
        }

        function parseNumber(value) {
            let raw = String(value ?? '').trim().replace(/\s+/g, '');

            if (raw === '') {
                return NaN;
            }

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

            if (element) {
                element.textContent = text;
            }
        }

        function fieldValue(row, field) {
            const input = row.querySelector('[data-field="' + field + '"]');

            if (!input) {
                return 0;
            }

            if (input.dataset.rawValue !== undefined && input.dataset.rawValue !== '') {
                const rawValue = Number(input.dataset.rawValue);

                if (Number.isFinite(rawValue)) {
                    return rawValue;
                }
            }

            return safeNumber(parseNumber(input.value));
        }

        function updateRowTotal(row) {
            const quantity = round3(fieldValue(row, 'quantity'));
            const unitPrice = fieldValue(row, 'unit_price');
            const lineTotal = round2(quantity * unitPrice);
            const output = row.querySelector('[data-line-total]');

            if (output) {
                output.textContent = 'Rp ' + currencyFormatter.format(lineTotal);
            }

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

            setText('summary-subtotal', 'Rp ' + currencyFormatter.format(subtotal));
            setText('summary-dpp', 'Rp ' + currencyFormatter.format(dpp));
            setText('summary-ppn-label', 'PPN ' + currencyFormatter.format(rate) + '%');
            setText('summary-ppn', 'Rp ' + currencyFormatter.format(ppn));
            setText('summary-total', 'Rp ' + currencyFormatter.format(total));
        }

        function updateRemoveButtons() {
            const rows = itemsContainer.querySelectorAll('[data-item-row]');

            rows.forEach(function (row) {
                const button = row.querySelector('[data-remove-item]');

                if (!button) {
                    return;
                }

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

                if (number) {
                    number.textContent = String(index + 1);
                }

                row.querySelectorAll('[data-field]').forEach(function (input) {
                    const field = input.dataset.field;
                    const id = 'item-' + index + '-' + field;

                    input.id = id;
                    input.name = 'items[' + index + '][' + field + ']';

                    const label = row.querySelector('label[data-label="' + field + '"]');

                    if (label) {
                        label.htmlFor = id;
                    }
                });
            });

            updateRemoveButtons();
        }

        function addRow() {
            if (!template) {
                return;
            }

            const wrapper = document.createElement('div');

            wrapper.innerHTML = template.innerHTML.replace(/__INDEX__/g, '0').trim();

            const row = wrapper.firstElementChild;

            if (!row) {
                return;
            }

            itemsContainer.appendChild(row);
            reindexRows();
            updateTotals();

            const firstInput = row.querySelector('[data-field="description"]');

            if (firstInput) {
                firstInput.focus();
            }
        }

        if (addButton) {
            addButton.addEventListener('click', addRow);
        }

        itemsContainer.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove-item]');

            if (!button) {
                return;
            }

            const rows = itemsContainer.querySelectorAll('[data-item-row]');

            if (rows.length <= 1) {
                return;
            }

            const row = button.closest('[data-item-row]');

            if (row) {
                row.remove();
            }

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

        itemsContainer.addEventListener('change', function (event) {
            const select = event.target;

            if (!(select instanceof HTMLSelectElement) || !select.matches('[data-unit-mode]')) {
                return;
            }

            const row = select.closest('[data-item-row]');

            if (!row) {
                return;
            }

            const baseQuantity = parseNumber(row.dataset.baseQuantity);
            const factor = parseNumber(row.dataset.conversionFactor);
            const quantityInput = row.querySelector('[data-field="quantity"]');
            const unitInput = row.querySelector('[data-field="unit"]');
            const priceInput = row.querySelector('[data-field="unit_price"]');

            if (select.value === 'converted') {
                if (Number.isFinite(baseQuantity) && Number.isFinite(factor)) {
                    const converted = Math.round((baseQuantity * factor + Number.EPSILON) * 1000) / 1000;

                    if (quantityInput) {
                        quantityInput.value = quantityFormatter.format(converted);
                        quantityInput.dataset.rawValue = String(converted);
                    }
                }

                if (unitInput) {
                    unitInput.value = row.dataset.conversionUnit || '';
                }
            } else {
                if (quantityInput && Number.isFinite(baseQuantity)) {
                    quantityInput.value = quantityFormatter.format(baseQuantity);
                    quantityInput.dataset.rawValue = String(baseQuantity);
                }

                if (unitInput) {
                    unitInput.value = row.dataset.baseUnit || '';
                }
            }

            // Harga harus diisi ulang sesuai satuan jual yang dipilih.
            if (priceInput) {
                priceInput.value = '';
                priceInput.dataset.rawValue = '';
                priceInput.focus();
            }

            updateTotals();
        });

        itemsContainer.addEventListener('focusout', function (event) {
            const input = event.target;

            if (!(input instanceof HTMLInputElement) || !input.matches('[data-number-input]')) {
                return;
            }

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

                if (Number.isFinite(parsed)) {
                    ppnInput.value = currencyFormatter.format(parsed);
                }

                updateTotals();
            });
        }

        if (customerSelect) {
            customerSelect.addEventListener('change', function () {
                const option = customerSelect.selectedOptions[0];

                if (!option || !option.value) {
                    return;
                }

                if (customerName && option.dataset.name !== undefined) {
                    customerName.value = option.dataset.name;
                }

                if (customerNpwp && option.dataset.npwp !== undefined) {
                    customerNpwp.value = option.dataset.npwp;
                }

                if (customerAddress && option.dataset.address !== undefined) {
                    customerAddress.value = option.dataset.address;
                }
            });
        }

        updateRemoveButtons();
        updateTotals();
    })();
</script>
