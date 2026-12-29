@extends('layouts.app')

@section('title', 'Cetak Alamat')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Menu Pembantu</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Cetak Alamat</h1>
            <p class="mt-1.5 max-w-xl text-sm text-slate-500">Kelola dan cetak alamat perusahaan dalam format label A4. Setiap label memuat data pengirim dan penerima.</p>
        </div>
        <div class="flex flex-shrink-0 flex-wrap items-center gap-2.5">
            <span class="inline-flex h-10 items-center gap-2 rounded-full bg-slate-100 px-3.5 text-xs font-semibold tabular-nums text-slate-600">
                {{ number_format($addresses->count(), 0, ',', '.') }} alamat tersimpan
            </span>
            <button
                type="button"
                data-open-create-address
                class="inline-flex h-10 items-center justify-center gap-2 rounded-full bg-sky-600 px-4 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Tambah Alamat
            </button>
        </div>
    </div>

    <div class="mb-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <div class="grid gap-3 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)] lg:items-start lg:gap-4">
            <div class="min-w-0">
                <label for="sender_id" class="mb-1.5 block text-sm font-medium text-slate-800">Pengirim <span class="font-normal text-slate-400">(berlaku untuk semua label yang dicetak)</span></label>
                @if ($senders->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada data pengirim. Klik <span class="font-semibold text-slate-700">Kelola Pengirim</span> untuk menambahkannya.</p>
                @else
                    @php($defaultSender = $senders->first())
                    <select id="sender_id" name="sender_id" form="print-addresses-form" class="block h-[42px] w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                        @foreach ($senders as $senderOption)
                            <option
                                value="{{ $senderOption->id }}"
                                data-company="{{ $senderOption->company_name }}"
                                data-address="{{ $senderOption->address }}"
                                data-attention="{{ $senderOption->attention ?? '' }}"
                                @selected($senderOption->id === $selectedSenderId)
                            >
                                {{ $senderOption->company_name }}{{ $senderOption->attention ? ' — '.$senderOption->attention : '' }}
                            </option>
                        @endforeach
                    </select>
                    <p id="sender-preview" class="mt-1.5 text-xs leading-relaxed text-slate-500">
                        {{ implode(' · ', array_filter([$defaultSender?->company_name, $defaultSender?->address, $defaultSender?->attention])) }}
                    </p>
                @endif
            </div>
            <div class="lg:pt-[26px]">
                <a href="{{ route('print-senders.index') }}" class="inline-flex h-[42px] w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
                    <svg class="h-4 w-4 flex-shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                    <span class="truncate">Kelola Pengirim</span>
                </a>
            </div>
        </div>
    </div>

    @if ($addresses->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm">
            <p class="text-sm font-medium text-slate-700">Belum ada alamat yang dapat dicetak.</p>
            <p class="mt-1 text-xs text-slate-500">Tambahkan alamat baru atau jalankan seeder alamat untuk mengimpor data dari berkas CSV.</p>
            <button
                type="button"
                data-open-create-address
                class="mt-4 inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700"
            >
                Tambah Alamat
            </button>
        </div>
    @else
        <div class="space-y-4">
            <form id="print-addresses-form" method="GET" action="{{ route('print-addresses.print') }}" target="_blank">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)_auto] lg:items-end">
                        <div>
                            <label for="address-search" class="mb-1.5 block text-sm font-medium text-slate-800">Cari alamat</label>
                            <div class="relative">
                                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7" />
                                    <path d="m20 20-3.5-3.5" />
                                </svg>
                                <input
                                    id="address-search"
                                    type="search"
                                    placeholder="Cari nama perusahaan, alamat, atau penerima..."
                                    autocomplete="off"
                                    class="block h-[42px] w-full rounded-xl border border-slate-300 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="address-layout" class="mb-1.5 block text-sm font-medium text-slate-800">Tata letak A4</label>
                            <select id="address-layout" name="layout" class="block h-[42px] w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                                @foreach ($layouts as $key => $layout)
                                    <option value="{{ $key }}" @selected($key === '2x5')>{{ $layout['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="lg:pt-[26px]">
                            <button type="submit" id="print-addresses-submit" class="inline-flex h-[42px] w-full items-center justify-center gap-2 rounded-xl bg-sky-600 px-5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 disabled:cursor-not-allowed disabled:opacity-50 lg:w-auto">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                    <path d="M6 14h12v7H6z" />
                                </svg>
                                Cetak Alamat
                            </button>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-col gap-1 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <p>Tombol cetak membuka halaman pratinjau A4 di tab baru, lalu siapkan kertas A4 dan klik tombol cetak di halaman tersebut.</p>
                        <p id="address-visible-count" class="flex-shrink-0 font-medium tabular-nums"></p>
                    </div>
                </div>
            </form>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
                    <label for="select-all-addresses" class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-slate-800">
                        <input id="select-all-addresses" type="checkbox" checked class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                        Pilih semua alamat
                    </label>
                    <p id="address-selected-count" class="text-xs font-medium tabular-nums text-slate-500"></p>
                </div>

                <div class="hidden border-b border-slate-100 bg-slate-50 px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 md:grid md:grid-cols-[1.25rem_minmax(0,1.1fr)_minmax(0,1.6fr)_minmax(0,1fr)_7rem] md:gap-4">
                    <span></span>
                    <span>Nama Perusahaan</span>
                    <span>Alamat</span>
                    <span>Penerima &amp; Handphone</span>
                    <span class="text-right">Aksi</span>
                </div>

                <div class="max-h-[65vh] overflow-y-auto">
                    @foreach ($addresses as $address)
                        <div
                            data-address-row
                            data-search="{{ mb_strtolower($address->company_name.' '.$address->address.' '.($address->recipient ?? '')) }}"
                            class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-x-3 gap-y-2 border-b border-slate-100 px-4 py-3.5 last:border-b-0 hover:bg-slate-50/70 md:grid-cols-[1.25rem_minmax(0,1.1fr)_minmax(0,1.6fr)_minmax(0,1fr)_7rem] md:gap-4 md:px-5"
                        >
                            <input
                                type="checkbox"
                                id="print-address-{{ $address->id }}"
                                form="print-addresses-form"
                                name="ids[]"
                                value="{{ $address->id }}"
                                checked
                                data-address-checkbox
                                class="mt-1 h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                            >
                            <label for="print-address-{{ $address->id }}" class="min-w-0 cursor-pointer">
                                <span class="block text-sm font-semibold leading-snug text-slate-900">{{ $address->company_name }}</span>
                                <span class="mt-1 block text-xs leading-relaxed text-slate-500 md:hidden">{{ $address->address !== '' ? $address->address : '—' }}</span>
                                @if ($address->recipient)
                                    <span class="mt-1 block text-xs leading-relaxed text-slate-500 md:hidden">Penerima: {{ $address->recipient }}</span>
                                @endif
                            </label>
                            <label for="print-address-{{ $address->id }}" class="hidden cursor-pointer text-sm leading-relaxed text-slate-600 md:block">{{ $address->address !== '' ? $address->address : '—' }}</label>
                            <label for="print-address-{{ $address->id }}" class="hidden cursor-pointer text-sm leading-relaxed text-slate-600 md:block">{{ $address->recipient ?: '—' }}</label>
                            <div class="col-start-2 flex items-center gap-2 md:col-start-auto md:justify-end">
                                <button
                                    type="button"
                                    data-edit-address
                                    data-action="{{ route('print-addresses.update', $address) }}"
                                    data-company="{{ $address->company_name }}"
                                    data-address="{{ $address->address }}"
                                    data-recipient="{{ $address->recipient ?? '' }}"
                                    class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                                >
                                    Ubah
                                </button>
                                <form method="POST" action="{{ route('print-addresses.destroy', $address) }}" data-confirm="Hapus alamat {{ $address->company_name }}?" data-submit-guard>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <dialog id="create-address-dialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="create-address-title">
            <form method="POST" action="{{ route('print-addresses.store') }}" data-submit-guard class="p-6">
                @csrf
                <h2 id="create-address-title" class="text-base font-semibold text-slate-900">Tambah Alamat Baru</h2>
                <p class="mt-1 text-sm text-slate-500">Alamat baru langsung tersimpan dan dapat dipilih untuk dicetak.</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="create-company" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Perusahaan</label>
                        <input id="create-company" name="company_name" type="text" value="{{ old('company_name') }}" required maxlength="255" placeholder="Contoh: PT. Contoh Sejahtera" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    </div>
                    <div>
                        <label for="create-address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat</label>
                        <textarea id="create-address" name="address" rows="3" required maxlength="2000" placeholder="Nama jalan, kelurahan, kecamatan, kota, kode pos" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">{{ old('address') }}</textarea>
                    </div>
                    <div>
                        <label for="create-recipient" class="mb-1.5 block text-sm font-medium text-slate-800">Penerima &amp; Handphone <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="create-recipient" name="recipient" type="text" value="{{ old('recipient') }}" maxlength="255" placeholder="Contoh: Pak Budi - 081234567890" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex items-center justify-center rounded-full bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700" data-loading-text="Menyimpan...">Simpan Alamat</button>
                </div>
            </form>
        </dialog>

        <dialog id="edit-address-dialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="edit-address-title">
            <form id="edit-address-form" method="POST" action="" data-submit-guard class="p-6">
                @csrf
                @method('PUT')
                <h2 id="edit-address-title" class="text-base font-semibold text-slate-900">Ubah Alamat</h2>
                <p class="mt-1 text-sm text-slate-500">Perbarui data alamat yang dipilih.</p>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="edit-company" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Perusahaan</label>
                        <input id="edit-company" name="company_name" type="text" required maxlength="255" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    </div>
                    <div>
                        <label for="edit-address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat</label>
                        <textarea id="edit-address" name="address" rows="3" required maxlength="2000" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"></textarea>
                    </div>
                    <div>
                        <label for="edit-recipient" class="mb-1.5 block text-sm font-medium text-slate-800">Penerima &amp; Handphone <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="edit-recipient" name="recipient" type="text" maxlength="255" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" data-close-dialog class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="inline-flex items-center justify-center rounded-full bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700" data-loading-text="Menyimpan...">Simpan Perubahan</button>
                </div>
            </form>
        </dialog>

        <script>
            (function () {
                const form = document.getElementById('print-addresses-form');
                const rows = Array.from(document.querySelectorAll('[data-address-row]'));
                const checkboxes = Array.from(document.querySelectorAll('[data-address-checkbox]'));
                const selectAll = document.getElementById('select-all-addresses');
                const search = document.getElementById('address-search');
                const countEl = document.getElementById('address-selected-count');
                const visibleEl = document.getElementById('address-visible-count');
                const submitButton = document.getElementById('print-addresses-submit');
                const senderSelect = document.getElementById('sender_id');
                const senderPreview = document.getElementById('sender-preview');

                function updateSenderPreview() {
                    if (!senderSelect || !senderPreview) {
                        return;
                    }

                    const option = senderSelect.options[senderSelect.selectedIndex];

                    if (!option) {
                        senderPreview.textContent = '';

                        return;
                    }

                    senderPreview.textContent = [option.dataset.company, option.dataset.address, option.dataset.attention]
                        .filter(function (part) {
                            return part && part.trim() !== '';
                        })
                        .join(' · ');
                }

                if (senderSelect) {
                    senderSelect.addEventListener('change', updateSenderPreview);
                }

                updateSenderPreview();

                function visibleRows() {
                    return rows.filter(function (row) {
                        return row.style.display !== 'none';
                    });
                }

                function updateState() {
                    const checked = checkboxes.filter(function (box) {
                        return box.checked;
                    }).length;

                    if (countEl) {
                        countEl.textContent = checked + ' dari ' + checkboxes.length + ' alamat dipilih';
                    }

                    if (selectAll) {
                        selectAll.checked = checkboxes.length > 0 && checked === checkboxes.length;
                        selectAll.indeterminate = checked > 0 && checked < checkboxes.length;
                    }

                    if (submitButton) {
                        submitButton.disabled = checked === 0;
                    }
                }

                checkboxes.forEach(function (box) {
                    box.addEventListener('change', updateState);
                });

                if (selectAll) {
                    selectAll.addEventListener('change', function () {
                        const target = selectAll.checked;

                        visibleRows().forEach(function (row) {
                            const box = row.querySelector('[data-address-checkbox]');

                            if (box) {
                                box.checked = target;
                            }
                        });

                        updateState();
                    });
                }

                if (search) {
                    search.addEventListener('input', function () {
                        const keyword = search.value.trim().toLowerCase();
                        let visibleCount = 0;

                        rows.forEach(function (row) {
                            const matches = keyword === '' || (row.dataset.search || '').includes(keyword);
                            row.style.display = matches ? '' : 'none';

                            if (matches) {
                                visibleCount++;
                            }
                        });

                        if (visibleEl) {
                            visibleEl.textContent = visibleCount + ' alamat ditampilkan';
                        }
                    });
                }

                if (form) {
                    form.addEventListener('submit', function (event) {
                        const anyChecked = checkboxes.some(function (box) {
                            return box.checked;
                        });

                        if (!anyChecked) {
                            event.preventDefault();
                        }
                    });
                }

                function wireDialog(dialog) {
                    if (!dialog) {
                        return;
                    }

                    dialog.addEventListener('click', function (event) {
                        if (event.target === dialog) {
                            dialog.close();
                        }
                    });

                    dialog.querySelectorAll('[data-close-dialog]').forEach(function (button) {
                        button.addEventListener('click', function () {
                            dialog.close();
                        });
                    });
                }

                const createDialog = document.getElementById('create-address-dialog');
                const editDialog = document.getElementById('edit-address-dialog');
                const editForm = document.getElementById('edit-address-form');

                wireDialog(createDialog);
                wireDialog(editDialog);

                document.querySelectorAll('[data-open-create-address]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        if (createDialog) {
                            createDialog.showModal();
                        }
                    });
                });

                document.querySelectorAll('[data-edit-address]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        if (!editForm || !editDialog) {
                            return;
                        }

                        editForm.action = button.dataset.action || '';
                        editForm.querySelector('[name="company_name"]').value = button.dataset.company || '';
                        editForm.querySelector('[name="address"]').value = button.dataset.address || '';
                        editForm.querySelector('[name="recipient"]').value = button.dataset.recipient || '';
                        editDialog.showModal();
                    });
                });

                updateState();

                if (visibleEl) {
                    visibleEl.textContent = rows.length + ' alamat ditampilkan';
                }
            })();
        </script>
    @endif
@endsection
