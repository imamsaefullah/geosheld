@extends('layouts.app')

@section('title', 'Kelola Pengirim')

@section('content')
    <div class="mb-4">
        <a href="{{ route('print-addresses.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700 transition hover:text-sky-800">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6" />
            </svg>
            Kembali ke Cetak Alamat
        </a>
    </div>

    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Menu Pembantu</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Kelola Pengirim</h1>
            <p class="mt-1.5 max-w-xl text-sm text-slate-500">Atur beberapa pengirim yang dapat dipilih saat mencetak alamat. Cocok untuk beberapa staff yang masing-masing mengirim paket atau dokumen.</p>
        </div>
        <div class="flex flex-shrink-0 flex-wrap items-center gap-2.5">
            <span class="inline-flex h-10 items-center gap-2 rounded-full bg-slate-100 px-3.5 text-xs font-semibold tabular-nums text-slate-600">
                {{ number_format($senders->count(), 0, ',', '.') }} pengirim tersimpan
            </span>
            <button
                type="button"
                data-open-create-sender
                class="inline-flex h-10 items-center justify-center gap-2 rounded-full bg-sky-600 px-4 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Tambah Pengirim
            </button>
        </div>
    </div>

    @if ($senders->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white px-6 py-12 text-center shadow-sm">
            <p class="text-sm font-medium text-slate-700">Belum ada data pengirim.</p>
            <p class="mt-1 text-xs text-slate-500">Tambahkan minimal satu pengirim agar alamat dapat dicetak.</p>
            <button
                type="button"
                data-open-create-sender
                class="mt-4 inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700"
            >
                Tambah Pengirim
            </button>
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="hidden border-b border-slate-100 bg-slate-50 px-5 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 md:grid md:grid-cols-[minmax(0,1.2fr)_minmax(0,1.8fr)_7rem] md:gap-4">
                <span>Nama Pengirim</span>
                <span>Alamat Pengirim</span>
                <span class="text-right">Aksi</span>
            </div>

            @foreach ($senders as $sender)
                <div class="grid grid-cols-1 items-start gap-x-3 gap-y-2 border-b border-slate-100 px-4 py-4 last:border-b-0 hover:bg-slate-50/70 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1.8fr)_7rem] md:gap-4 md:px-5">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold leading-snug text-slate-900">{{ $sender->company_name }}</p>
                        @if ($sender->attention)
                            <p class="mt-1 text-xs font-semibold leading-relaxed text-sky-700">{{ $sender->attention }}</p>
                        @endif
                    </div>
                    <p class="text-sm leading-relaxed text-slate-600">{{ $sender->address }}</p>
                    <div class="flex items-center gap-2 md:justify-end">
                        <button
                            type="button"
                            data-edit-sender
                            data-action="{{ route('print-senders.update', $sender) }}"
                            data-company="{{ $sender->company_name }}"
                            data-address="{{ $sender->address }}"
                            data-attention="{{ $sender->attention ?? '' }}"
                            class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50"
                        >
                            Ubah
                        </button>
                        <form method="POST" action="{{ route('print-senders.destroy', $sender) }}" data-confirm="Hapus pengirim {{ $sender->company_name }}{{ $sender->attention ? ' ('.$sender->attention.')' : '' }}?" data-submit-guard>
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                @disabled($senders->count() <= 1)
                                title="{{ $senders->count() <= 1 ? 'Minimal harus ada satu pengirim' : '' }}"
                                class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-rose-200 disabled:hover:bg-white"
                                data-loading-text="Menghapus..."
                            >
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <dialog id="create-sender-dialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="create-sender-title">
        <form method="POST" action="{{ route('print-senders.store') }}" data-submit-guard class="p-6">
            @csrf
            <h2 id="create-sender-title" class="text-base font-semibold text-slate-900">Tambah Pengirim</h2>
            <p class="mt-1 text-sm text-slate-500">Tambahkan staff pengirim lain. Nama perusahaan dan alamat terisi dari pengirim pertama; cukup ganti nama pengirim (UP) bila alamat PT sama.</p>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="create-sender-company" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Perusahaan</label>
                    <input id="create-sender-company" name="company_name" type="text" value="{{ old('company_name', $templateSender?->company_name) }}" required maxlength="255" placeholder="Contoh: PT. Sanchuan Packing Indonesia" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                </div>
                <div>
                    <label for="create-sender-address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Pengirim</label>
                    <textarea id="create-sender-address" name="address" rows="3" required maxlength="2000" placeholder="Alamat lengkap pengirim" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">{{ old('address', $templateSender?->address) }}</textarea>
                </div>
                <div>
                    <label for="create-sender-attention" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Pengirim / UP <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="create-sender-attention" name="attention" type="text" value="{{ old('attention') }}" maxlength="255" placeholder="Contoh: UP IMAM SAEFULLA" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                </div>
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <button type="button" data-close-dialog class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-full bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700" data-loading-text="Menyimpan...">Simpan Pengirim</button>
            </div>
        </form>
    </dialog>

    <dialog id="edit-sender-dialog" class="w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="edit-sender-title">
        <form id="edit-sender-form" method="POST" action="" data-submit-guard class="p-6">
            @csrf
            @method('PUT')
            <h2 id="edit-sender-title" class="text-base font-semibold text-slate-900">Ubah Pengirim</h2>
            <p class="mt-1 text-sm text-slate-500">Perbarui data pengirim yang dipilih.</p>

            <div class="mt-5 space-y-4">
                <div>
                    <label for="edit-sender-company" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Perusahaan</label>
                    <input id="edit-sender-company" name="company_name" type="text" required maxlength="255" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                </div>
                <div>
                    <label for="edit-sender-address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat Pengirim</label>
                    <textarea id="edit-sender-address" name="address" rows="3" required maxlength="2000" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"></textarea>
                </div>
                <div>
                    <label for="edit-sender-attention" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Pengirim / UP <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="edit-sender-attention" name="attention" type="text" maxlength="255" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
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

            const createDialog = document.getElementById('create-sender-dialog');
            const editDialog = document.getElementById('edit-sender-dialog');
            const editForm = document.getElementById('edit-sender-form');

            wireDialog(createDialog);
            wireDialog(editDialog);

            document.querySelectorAll('[data-open-create-sender]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (createDialog) {
                        createDialog.showModal();
                    }
                });
            });

            document.querySelectorAll('[data-edit-sender]').forEach(function (button) {
                button.addEventListener('click', function () {
                    if (!editForm || !editDialog) {
                        return;
                    }

                    editForm.action = button.dataset.action || '';
                    editForm.querySelector('[name="company_name"]').value = button.dataset.company || '';
                    editForm.querySelector('[name="address"]').value = button.dataset.address || '';
                    editForm.querySelector('[name="attention"]').value = button.dataset.attention || '';
                    editDialog.showModal();
                });
            });
        })();
    </script>
@endsection
