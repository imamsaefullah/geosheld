@php
    use App\Models\CashEntry;
    use App\Support\NumberInput;

    $isEdit = isset($entry);
    $action = $isEdit ? route('cash-entries.update', $entry) : route('cash-entries.store');

    $typeValue = old('type', $isEdit ? $entry->type : ($prefillType ?? CashEntry::TYPE_IN));
    $entryNoValue = old('entry_no', $isEdit ? $entry->entry_no : '');
    $entryDateValue = old('entry_date', $isEdit ? $entry->entry_date->format('Y-m-d') : now()->toDateString());
    $categoryValue = old('category', $isEdit ? ($entry->category ?? '') : '');
    $descriptionValue = old('description', $isEdit ? $entry->description : '');
    $methodValue = old('method', $isEdit ? $entry->method : 'tunai');
    $bankValue = old('bank_code', $isEdit ? ($entry->bank_code ?? '') : '');
    $referenceValue = old('reference_no', $isEdit ? ($entry->reference_no ?? '') : '');
    $noteValue = old('note', $isEdit ? ($entry->note ?? '') : '');

    $rawAmount = old('amount', $isEdit ? (float) $entry->amount : '');
    $normalizedAmount = $rawAmount === '' || $rawAmount === null ? '' : NumberInput::normalize($rawAmount);
    $amountDisplay = is_numeric($normalizedAmount) ? NumberInput::format($normalizedAmount, 2) : (string) $rawAmount;

    $inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" data-submit-guard data-loading-text="Menyimpan...">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- Jenis kas --}}
    <section class="space-y-4">
        <div class="flex items-start gap-3 border-b border-slate-100 pb-4">
            <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1" />
                    <path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H5a2 2 0 0 1-2-2Z" />
                    <path d="M16.5 13.5h.01" />
                </svg>
            </span>
            <div>
                <h2 class="text-base font-semibold text-slate-900">Data Kas</h2>
                <p class="mt-0.5 text-sm text-slate-500">Catat setiap uang masuk dan keluar dari kas atau rekening perusahaan agar saldo berjalan selalu terpantau.</p>
            </div>
        </div>

        <div class="rounded-xl border border-emerald-100 bg-emerald-50/70 px-3.5 py-3 text-xs leading-relaxed text-emerald-800">
            Format angka Indonesia: gunakan titik untuk ribuan dan koma untuk desimal. Contoh jumlah <span class="font-semibold">5.000.000</span> atau <span class="font-semibold">1.250.000,50</span>.
        </div>

        <fieldset>
            <legend class="mb-1.5 block text-sm font-medium text-slate-800">Jenis Kas <span class="text-rose-500">*</span></legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="relative flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 transition hover:border-slate-300 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 has-[:checked]:ring-4 has-[:checked]:ring-emerald-500/10">
                    <input type="radio" name="type" value="{{ CashEntry::TYPE_IN }}" class="peer sr-only" @checked($typeValue === CashEntry::TYPE_IN)>
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 19V5M5 12l7-7 7 7" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-900">Kas Masuk</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Penerimaan uang / dana masuk</span>
                    </span>
                </label>
                <label class="relative flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3.5 transition hover:border-slate-300 has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50 has-[:checked]:ring-4 has-[:checked]:ring-rose-500/10">
                    <input type="radio" name="type" value="{{ CashEntry::TYPE_OUT }}" class="peer sr-only" @checked($typeValue === CashEntry::TYPE_OUT)>
                    <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14M5 12l7 7 7-7" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-slate-900">Kas Keluar</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Pengeluaran / pembayaran biaya</span>
                    </span>
                </label>
            </div>
            @error('type')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="grid gap-5 sm:grid-cols-6">
            <div class="sm:col-span-2">
                <label for="entry_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. Entri <span class="font-normal text-slate-400">(opsional)</span></label>
                <input
                    id="entry_no"
                    name="entry_no"
                    type="text"
                    value="{{ $entryNoValue }}"
                    placeholder="{{ $nextEntryNo ?? 'Otomatis' }}"
                    autocomplete="off"
                    class="{{ $inputClass }} font-mono text-xs @error('entry_no') border-rose-400 @enderror"
                >
                <p class="mt-1.5 text-xs text-slate-500">Kosongkan untuk memakai nomor otomatis.</p>
                @error('entry_no')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="entry_date" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal <span class="text-rose-500">*</span></label>
                <input
                    id="entry_date"
                    name="entry_date"
                    type="date"
                    value="{{ $entryDateValue }}"
                    required
                    class="{{ $inputClass }} tabular-nums @error('entry_date') border-rose-400 @enderror"
                >
                @error('entry_date')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-2">
                <label for="amount" class="mb-1.5 block text-sm font-medium text-slate-800">Jumlah <span class="text-rose-500">*</span></label>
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
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-800">Keterangan / Uraian <span class="text-rose-500">*</span></label>
                <input
                    id="description"
                    name="description"
                    type="text"
                    value="{{ $descriptionValue }}"
                    required
                    placeholder="mis. Bayar pembelian bahan, gaji karyawan, pembayaran customer..."
                    autocomplete="off"
                    class="{{ $inputClass }} @error('description') border-rose-400 @enderror"
                >
                @error('description')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-3">
                <label for="category" class="mb-1.5 block text-sm font-medium text-slate-800">Kategori <span class="font-normal text-slate-400">(opsional)</span></label>
                <input
                    id="category"
                    name="category"
                    type="text"
                    value="{{ $categoryValue }}"
                    list="cash-category-list"
                    placeholder="Pilih atau ketik kategori"
                    autocomplete="off"
                    class="{{ $inputClass }} @error('category') border-rose-400 @enderror"
                >
                <datalist id="cash-category-list">
                    @foreach (CashEntry::CATEGORY_SUGGESTIONS as $typeKey => $suggestions)
                        <optgroup label="{{ CashEntry::TYPES[$typeKey] }}">
                            @foreach ($suggestions as $suggestion)
                                <option value="{{ $suggestion }}"></option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </datalist>
                @error('category')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-3">
                <label for="method" class="mb-1.5 block text-sm font-medium text-slate-800">Metode <span class="text-rose-500">*</span></label>
                <select id="method" name="method" required class="{{ $inputClass }} @error('method') border-rose-400 @enderror">
                    @foreach (CashEntry::METHODS as $methodKey => $methodLabel)
                        <option value="{{ $methodKey }}" @selected($methodValue === $methodKey)>{{ $methodLabel }}</option>
                    @endforeach
                </select>
                @error('method')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-3">
                <label for="bank_code" class="mb-1.5 block text-sm font-medium text-slate-800">Bank <span class="font-normal text-slate-400">(opsional)</span></label>
                <select id="bank_code" name="bank_code" class="{{ $inputClass }} @error('bank_code') border-rose-400 @enderror">
                    <option value="">— Tunai / tidak disebutkan —</option>
                    @foreach (CashEntry::BANKS as $bankKey => $bankLabel)
                        <option value="{{ $bankKey }}" @selected($bankValue === $bankKey)>{{ $bankLabel }}</option>
                    @endforeach
                </select>
                @error('bank_code')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="sm:col-span-3">
                <label for="reference_no" class="mb-1.5 block text-sm font-medium text-slate-800">No. Referensi / Bukti <span class="font-normal text-slate-400">(opsional)</span></label>
                <input
                    id="reference_no"
                    name="reference_no"
                    type="text"
                    value="{{ $referenceValue }}"
                    placeholder="mis. no. kwitansi, no. transfer, no. nota"
                    autocomplete="off"
                    class="{{ $inputClass }} @error('reference_no') border-rose-400 @enderror"
                >
                @error('reference_no')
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

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ route('cash-entries.index') }}" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Batal</a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700" data-loading-text="Menyimpan...">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12l5 5L20 7" />
            </svg>
            <span data-button-label>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Entri Kas' }}</span>
        </button>
    </div>
</form>
