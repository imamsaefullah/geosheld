@php
    $movementItems = $formItems ?? ($allItems ?? ($items ?? collect()));
    $movementCustomers = $formCustomers ?? ($customers ?? collect());
    $selectedItem = old('item_id', request('item_id'));
    $selectedCustomer = old('customer_id', request('customer_id'));
    $selectedType = old('type', 'in');
    $movementTitle = $movementTitle ?? 'Form Cepat Barang Masuk & Keluar';
@endphp

<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-base font-semibold text-slate-900">{{ $movementTitle }}</h2>
            <p class="mt-1 text-sm text-slate-500">Setiap transaksi otomatis memperbarui stok barang.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            Tercatat di kartu stok
        </span>
    </div>

    @if ($movementItems->isEmpty())
        <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
            @if (auth()->user()->canAccessFeature('items.manage'))
                Belum ada barang. <a href="{{ route('items.create') }}" class="font-semibold text-sky-700 hover:text-sky-800">Tambahkan barang terlebih dahulu</a> untuk mulai mencatat mutasi stok.
            @else
                Belum ada barang. Hubungi superadmin untuk menambahkan data barang.
            @endif
        </div>
    @elseif ($movementCustomers->isEmpty())
        <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center text-sm text-slate-500">
            @if (auth()->user()->canAccessFeature('customers.manage'))
                Belum ada customer/PT. <a href="{{ route('customers.create') }}" class="font-semibold text-sky-700 hover:text-sky-800">Tambahkan customer terlebih dahulu</a> agar barang masuk/keluar dapat dicatat untuk PT yang tepat.
            @else
                Belum ada customer/PT. Hubungi superadmin untuk menambahkan data customer.
            @endif
        </div>
    @else
        <form method="POST" action="{{ route('movements.store') }}" class="mt-5 space-y-4" data-submit-guard data-loading-text="Menyimpan...">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="movement-item" class="mb-1.5 block text-sm font-medium text-slate-800">Barang</label>
                    <select id="movement-item" name="item_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                        <option value="">Pilih barang...</option>
                        @foreach ($movementItems as $itemOption)
                            <option value="{{ $itemOption->id }}" @selected((string) $selectedItem === (string) $itemOption->id)>
                                {{ $itemOption->sku }} — {{ $itemOption->name }} (stok: {{ number_format($itemOption->current_stock, 0, ',', '.') }} {{ $itemOption->unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="movement-customer" class="block text-sm font-medium text-slate-800">Customer / PT</label>
                        @if (auth()->user()->canAccessFeature('customers.manage'))
                            <a href="{{ route('customers.create') }}" class="text-xs font-semibold text-sky-700 transition hover:text-sky-800">+ Tambah customer</a>
                        @endif
                    </div>
                    <select id="movement-customer" name="customer_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                        <option value="">Pilih customer / PT...</option>
                        @foreach ($movementCustomers as $customerOption)
                            <option value="{{ $customerOption->id }}" @selected((string) $selectedCustomer === (string) $customerOption->id)>
                                {{ $customerOption->name }} — {{ $customerOption->npwp }}
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500">Mutasi ini akan tercatat untuk PT yang dipilih.</p>
                </div>

                <div>
                    <span class="mb-1.5 block text-sm font-medium text-slate-800">Jenis mutasi</span>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="in" class="peer sr-only" @checked($selectedType === 'in')>
                            <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-600 transition peer-checked:border-emerald-500 peer-checked:bg-emerald-50 peer-checked:text-emerald-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 19V5M6 11l6-6 6 6" />
                                </svg>
                                Masuk (in)
                            </span>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="type" value="out" class="peer sr-only" @checked($selectedType === 'out')>
                            <span class="flex items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-semibold text-slate-600 transition peer-checked:border-rose-500 peer-checked:bg-rose-50 peer-checked:text-rose-700">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 5v14M6 13l6 6 6-6" />
                                </svg>
                                Keluar (out)
                            </span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="movement-quantity" class="mb-1.5 block text-sm font-medium text-slate-800">Jumlah</label>
                    <input
                        id="movement-quantity"
                        name="quantity"
                        type="number"
                        min="1"
                        step="1"
                        value="{{ old('quantity') }}"
                        required
                        placeholder="Contoh: 50"
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                    >
                </div>

                <div>
                    <label for="movement-reference" class="mb-1.5 block text-sm font-medium text-slate-800">No. referensi <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input
                        id="movement-reference"
                        name="reference_no"
                        type="text"
                        value="{{ old('reference_no') }}"
                        placeholder="No. surat jalan / bon"
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                    >
                </div>

                <div>
                    <label for="movement-moved-at" class="mb-1.5 block text-sm font-medium text-slate-800">Tanggal &amp; waktu</label>
                    <input
                        id="movement-moved-at"
                        name="moved_at"
                        type="datetime-local"
                        value="{{ old('moved_at', now()->format('Y-m-d\TH:i')) }}"
                        required
                        class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                    >
                </div>

                <div>
                    <label for="movement-note" class="mb-1.5 block text-sm font-medium text-slate-800">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input
                        id="movement-note"
                        name="note"
                        type="text"
                        value="{{ old('note') }}"
                        placeholder="Keterangan singkat"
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
                    <span data-button-label>Simpan Mutasi</span>
                </button>
            </div>
        </form>
    @endif
</div>
