@php
    use App\Models\Payment;
    use App\Support\NumberInput;

    $isEdit = isset($payment);
    $action = $isEdit ? route('payments.update', $payment) : route('payments.store');
    $prefill = $prefill ?? [];
    $customers = $customers ?? collect();
    $targets = $targets ?? ['invoices' => [], 'proforma_invoices' => []];
    $invoiceTargets = $targets['invoices'] ?? [];
    $piTargets = $targets['proforma_invoices'] ?? [];

    $paymentNoValue = old('payment_no', $isEdit ? $payment->payment_no : ($prefill['payment_no'] ?? ''));
    $paymentDateValue = old('payment_date', $isEdit
        ? $payment->payment_date->format('Y-m-d')
        : ($prefill['payment_date'] ?? now()->toDateString()));
    $customerIdValue = (string) old('customer_id', $isEdit ? ($payment->customer_id ?? '') : ($prefill['customer_id'] ?? ''));
    $customerNameValue = old('customer_name', $isEdit ? $payment->customer_name : ($prefill['customer_name'] ?? ''));
    $bankValue = (string) old('bank_code', $isEdit ? ($payment->bank_code ?? '') : ($prefill['bank_code'] ?? ''));
    $methodValue = (string) old('method', $isEdit ? ($payment->method ?? Payment::METHOD_TRANSFER) : ($prefill['method'] ?? Payment::METHOD_TRANSFER));
    $referenceValue = old('reference_no', $isEdit ? ($payment->reference_no ?? '') : ($prefill['reference_no'] ?? ''));
    $noteValue = old('note', $isEdit ? ($payment->note ?? '') : ($prefill['note'] ?? ''));

    $displayInput = function (mixed $value): string {
        if ($value === null || $value === '') {
            return '';
        }

        $normalized = NumberInput::normalize($value);

        return is_numeric($normalized) ? NumberInput::format($normalized, 2) : (string) $value;
    };

    $amountDisplay = $displayInput(old('amount', $isEdit ? (float) $payment->amount : ($prefill['amount'] ?? '')));

    if (old('allocations') !== null) {
        $allocationRows = old('allocations');
    } elseif ($isEdit) {
        $allocationRows = $payment->allocations
            ->map(fn ($allocation) => [
                'target' => $allocation->targetKey(),
                'amount' => (float) $allocation->amount,
            ])
            ->all();
    } else {
        $allocationRows = $prefill['allocations'] ?? [];
    }

    if (! is_array($allocationRows)) {
        $allocationRows = [];
    }

    $allocationRows = array_values(array_filter($allocationRows, 'is_array'));

    if (count($allocationRows) === 0) {
        $allocationRows = [['target' => '', 'amount' => '']];
    }

    $knownTargetKeys = collect($invoiceTargets)
        ->merge($piTargets)
        ->pluck('key')
        ->all();

    $inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15';
@endphp

<form id="payment-form" method="POST" action="{{ $action }}" class="space-y-6" data-submit-guard data-loading-text="Menyimpan...">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if (! $isEdit && ! empty($prefillNotice))
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
            {{ $prefillNotice }}
        </div>
    @endif

    {{-- 1. Data pembayaran --}}
    <section class="space-y-4">
        <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="2" y="6" width="20" height="12" rx="2" />
                    <circle cx="12" cy="12" r="2.5" />
                    <path d="M6 12h.01M18 12h.01" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-slate-900">Data Pembayaran</h2>
                <p class="mt-0.5 text-sm text-slate-500">Catat penerimaan dana sesuai mutasi bank (mis. BNI) atau bukti pembayaran customer. Pembayaran bisa dicatat sebelum atau sesudah invoice/PI terbit.</p>
            </div>
        </div>

        <div class="rounded-xl border border-sky-100 bg-sky-50/70 px-3.5 py-3 text-xs leading-relaxed text-sky-800">
            Format angka Indonesia: gunakan titik untuk ribuan dan koma untuk desimal. Contoh jumlah <span class="font-semibold">5.000.000</span> atau <span class="font-semibold">1.250.000,50</span>.
        </div>

        <div class="grid gap-5 sm:grid-cols-6">
            <div class="sm:col-span-2">
                <label for="payment_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. Pembayaran <span class="font-normal text-slate-400">(opsional)</span></label>
                <input
                    id="payment_no"
                    name="payment_no"
                    type="text"
                    value="{{ $paymentNoValue }}"
                    placeholder="{{ $nextPaymentNo ?? ($payment->payment_no ?? 'Otomatis') }}"
                    autocomplete="off"
                    class="{{ $inputClass }} font-mono text-xs @error('payment_no') border-rose-400 @enderror"
                >
                <p class="mt-1.5 text-xs text-slate-500">Kosongkan untuk memakai nomor otomatis.</p>
                @error('payment_no')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="payment_date" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal Pembayaran <span class="text-rose-500">*</span></label>
                <input
                    id="payment_date"
                    name="payment_date"
                    type="date"
                    value="{{ $paymentDateValue }}"
                    required
                    class="{{ $inputClass }} tabular-nums @error('payment_date') border-rose-400 @enderror"
                >
                @error('payment_date')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="method" class="mb-1.5 block text-sm font-medium text-slate-800">Metode <span class="text-rose-500">*</span></label>
                <select id="method" name="method" required class="{{ $inputClass }} @error('method') border-rose-400 @enderror">
                    @foreach (Payment::METHODS as $methodKey => $methodLabel)
                        <option value="{{ $methodKey }}" @selected($methodValue === $methodKey)>{{ $methodLabel }}</option>
                    @endforeach
                </select>
                @error('method')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-3">
                <label for="customer_id" class="mb-1.5 block text-sm font-medium text-slate-800">Customer <span class="font-normal text-slate-400">(dari master)</span></label>
                <select id="customer_id" name="customer_id" class="{{ $inputClass }} @error('customer_id') border-rose-400 @enderror">
                    <option value="">— Tanpa / isi manual —</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" data-name="{{ $customer->name }}" @selected($customerIdValue === (string) $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
                @error('customer_id')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-3">
                <label for="customer_name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Customer <span class="text-rose-500">*</span></label>
                <input
                    id="customer_name"
                    name="customer_name"
                    type="text"
                    value="{{ $customerNameValue }}"
                    required
                    autocomplete="off"
                    class="{{ $inputClass }} @error('customer_name') border-rose-400 @enderror"
                >
                @error('customer_name')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="bank_code" class="mb-1.5 block text-sm font-medium text-slate-800">Bank Sumber Mutasi</label>
                <select id="bank_code" name="bank_code" class="{{ $inputClass }} @error('bank_code') border-rose-400 @enderror">
                    <option value="">— Tidak disebutkan —</option>
                    @foreach (Payment::BANKS as $bankKey => $bankLabel)
                        <option value="{{ $bankKey }}" @selected($bankValue === $bankKey)>{{ $bankLabel }}</option>
                    @endforeach
                </select>
                @error('bank_code')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="reference_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. Referensi Bank / Slip</label>
                <input
                    id="reference_no"
                    name="reference_no"
                    type="text"
                    value="{{ $referenceValue }}"
                    placeholder="mis. mutasi BNI / no. slip"
                    autocomplete="off"
                    class="{{ $inputClass }} @error('reference_no') border-rose-400 @enderror"
                >
                @error('reference_no')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-800">Jumlah Pembayaran <span class="text-rose-500">*</span></label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm font-medium text-slate-400">Rp</span>
                    <input
                        id="amount"
                        name="amount"
                        type="text"
                        inputmode="decimal"
                        value="{{ $amountDisplay }}"
                        required
                        placeholder="0"
                        autocomplete="off"
                        class="{{ $inputClass }} pl-10 text-right tabular-nums @error('amount') border-rose-400 @enderror"
                    >
                </div>
                @error('amount')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-6">
                <label for="note" class="mb-1.5 block text-sm font-medium text-slate-800">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="note" name="note" rows="2" class="{{ $inputClass }} @error('note') border-rose-400 @enderror">{{ $noteValue }}</textarea>
                @error('note')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>

    {{-- 2. Alokasi pembayaran --}}
    <section class="space-y-4 border-t border-slate-100 pt-6">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" />
                        <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Alokasi ke Invoice / PI</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Opsional. Alokasikan penuh atau sebagian ke satu atau beberapa invoice/PI. Sisa yang belum dialokasikan tersimpan sebagai kredit customer dan dapat dialokasikan nanti.</p>
                </div>
            </div>
            <button
                type="button"
                id="add-allocation-button"
                class="inline-flex flex-shrink-0 items-center justify-center gap-1.5 rounded-xl border border-violet-200 bg-white px-3.5 py-2 text-xs font-semibold text-violet-700 shadow-sm transition hover:border-violet-300 hover:bg-violet-50"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Tambah Baris Alokasi
            </button>
        </div>

        @foreach ($errors->getBag('default')->getMessages() as $errorKey => $errorMessages)
            @if ($errorKey === 'allocations' || str_starts_with($errorKey, 'allocations.'))
                <p class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">{{ $errorMessages[0] }}</p>
            @endif
        @endforeach

        @if (count($invoiceTargets) === 0 && count($piTargets) === 0)
            <p class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm text-slate-500">
                Belum ada invoice atau PI yang memiliki sisa tagihan. Pembayaran tetap dapat disimpan sebagai kredit customer untuk dialokasikan nanti.
            </p>
        @endif

        <div id="payment-allocation-rows" class="space-y-3" data-next-index="{{ count($allocationRows) }}">
            @foreach ($allocationRows as $index => $row)
                @php
                    $targetValue = (string) ($row['target'] ?? '');
                    $rowAmountDisplay = $displayInput($row['amount'] ?? '');
                @endphp
                <div class="payment-allocation-row grid gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end">
                    <div class="min-w-0">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Invoice / PI Tujuan</label>
                        <select name="allocations[{{ $index }}][target]" class="{{ $inputClass }} text-xs">
                            <option value="">— Tanpa alokasi (kredit customer) —</option>
                            @if (count($invoiceTargets) > 0)
                                <optgroup label="Invoice">
                                    @foreach ($invoiceTargets as $target)
                                        <option value="{{ $target['key'] }}" @selected($targetValue === $target['key'])>{{ $target['label'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if (count($piTargets) > 0)
                                <optgroup label="Proforma Invoice (PI)">
                                    @foreach ($piTargets as $target)
                                        <option value="{{ $target['key'] }}" @selected($targetValue === $target['key'])>{{ $target['label'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if ($targetValue !== '' && ! in_array($targetValue, $knownTargetKeys, true))
                                <option value="{{ $targetValue }}" selected>Dokumen {{ $targetValue }}</option>
                            @endif
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-600">Nominal Alokasi</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">Rp</span>
                            <input
                                type="text"
                                inputmode="decimal"
                                name="allocations[{{ $index }}][amount]"
                                value="{{ $rowAmountDisplay }}"
                                placeholder="0"
                                autocomplete="off"
                                class="{{ $inputClass }} pl-9 text-right text-xs tabular-nums"
                            >
                        </div>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-2.5 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50"
                        data-remove-allocation
                    >
                        Hapus
                    </button>
                </div>
            @endforeach
        </div>

        <template id="payment-allocation-template">
            <div class="payment-allocation-row grid gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3 sm:grid-cols-[minmax(0,1fr)_12rem_auto] sm:items-end">
                <div class="min-w-0">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Invoice / PI Tujuan</label>
                    <select name="allocations[__INDEX__][target]" class="{{ $inputClass }} text-xs">
                        <option value="">— Tanpa alokasi (kredit customer) —</option>
                        @if (count($invoiceTargets) > 0)
                            <optgroup label="Invoice">
                                @foreach ($invoiceTargets as $target)
                                    <option value="{{ $target['key'] }}">{{ $target['label'] }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if (count($piTargets) > 0)
                            <optgroup label="Proforma Invoice (PI)">
                                @foreach ($piTargets as $target)
                                    <option value="{{ $target['key'] }}">{{ $target['label'] }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-600">Nominal Alokasi</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400">Rp</span>
                        <input
                            type="text"
                            inputmode="decimal"
                            name="allocations[__INDEX__][amount]"
                            value=""
                            placeholder="0"
                            autocomplete="off"
                            class="{{ $inputClass }} pl-9 text-right text-xs tabular-nums"
                        >
                    </div>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-2.5 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50"
                    data-remove-allocation
                >
                    Hapus
                </button>
            </div>
        </template>

        <div class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs text-slate-600 sm:grid-cols-2">
            <p>Total alokasi: <span id="allocation-total" class="font-semibold tabular-nums text-slate-900">Rp 0</span></p>
            <p class="sm:text-right">Sisa belum dialokasikan: <span id="allocation-remaining" class="font-semibold tabular-nums text-slate-900">Rp 0</span></p>
        </div>
    </section>

    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a
            href="{{ $isEdit ? route('payments.show', $payment) : route('payments.index') }}"
            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
        >
            Batal
        </a>
        <button
            type="submit"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700"
            data-loading-text="Menyimpan..."
        >
            <span data-button-label>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pembayaran' }}</span>
        </button>
    </div>
</form>

<script>
    (function () {
        const form = document.getElementById('payment-form');
        if (!form) {
            return;
        }

        const rows = document.getElementById('payment-allocation-rows');
        const template = document.getElementById('payment-allocation-template');
        const addButton = document.getElementById('add-allocation-button');
        const customerSelect = document.getElementById('customer_id');
        const customerNameInput = document.getElementById('customer_name');
        const amountInput = document.getElementById('amount');
        const totalOutput = document.getElementById('allocation-total');
        const remainingOutput = document.getElementById('allocation-remaining');

        function parseNumber(value) {
            if (typeof value === 'number') {
                return value;
            }

            let text = String(value || '').trim();
            if (text === '') {
                return 0;
            }

            text = text.replace(/^rp\.?\s*/i, '').replace(/\s+/g, '');

            if (text.includes(',')) {
                text = text.replace(/\./g, '').replace(',', '.');
            } else if (/^-?\d{1,3}(\.\d{3})+$/.test(text)) {
                text = text.replace(/\./g, '');
            }

            const parsed = parseFloat(text);

            return Number.isFinite(parsed) ? parsed : 0;
        }

        function formatRupiah(value) {
            return 'Rp ' + Math.round(value).toLocaleString('id-ID');
        }

        function updateSummary() {
            let allocated = 0;

            rows.querySelectorAll('input[name$="[amount]"]').forEach(function (input) {
                allocated += parseNumber(input.value);
            });

            const paymentAmount = parseNumber(amountInput ? amountInput.value : '');

            if (totalOutput) {
                totalOutput.textContent = formatRupiah(allocated);
            }

            if (remainingOutput) {
                const remaining = Math.max(0, paymentAmount - allocated);
                remainingOutput.textContent = formatRupiah(remaining);
                remainingOutput.classList.toggle('text-rose-600', allocated > paymentAmount + 0.005);
            }
        }

        if (customerSelect && customerNameInput) {
            customerSelect.addEventListener('change', function () {
                const option = customerSelect.options[customerSelect.selectedIndex];
                const name = option ? option.getAttribute('data-name') : '';

                if (name) {
                    customerNameInput.value = name;
                }
            });
        }

        if (addButton && template && rows) {
            addButton.addEventListener('click', function () {
                const nextIndex = parseInt(rows.getAttribute('data-next-index') || '0', 10);
                rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex)));
                rows.setAttribute('data-next-index', String(nextIndex + 1));
                updateSummary();
            });
        }

        if (rows) {
            rows.addEventListener('click', function (event) {
                const button = event.target.closest('[data-remove-allocation]');
                if (!button) {
                    return;
                }

                const row = button.closest('.payment-allocation-row');
                if (row) {
                    row.remove();
                }

                updateSummary();
            });

            rows.addEventListener('input', function (event) {
                if (event.target.matches('input[name$="[amount]"]')) {
                    updateSummary();
                }
            });
        }

        if (amountInput) {
            amountInput.addEventListener('input', updateSummary);
        }

        updateSummary();
    })();
</script>
