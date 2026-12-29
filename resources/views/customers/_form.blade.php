@php
    $isEdit = isset($customer);
    $action = $isEdit ? route('customers.update', $customer) : route('customers.store');
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" data-submit-guard data-loading-text="Menyimpan...">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama PT / Customer <span class="text-rose-500">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $customer->name ?? '') }}"
                required
                placeholder="Contoh: PT Nusantara Foods"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('name') border-rose-400 @enderror"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="npwp" class="mb-1.5 block text-sm font-medium text-slate-800">NPWP <span class="text-rose-500">*</span></label>
            <input
                id="npwp"
                name="npwp"
                type="text"
                value="{{ old('npwp', $customer->npwp ?? '') }}"
                required
                placeholder="Contoh: 01.234.567.8-901.000"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('npwp') border-rose-400 @enderror"
            >
            <p class="mt-1.5 text-xs text-slate-500">NPWP harus unik untuk setiap customer.</p>
            @error('npwp')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="address" class="mb-1.5 block text-sm font-medium text-slate-800">Alamat <span class="text-rose-500">*</span></label>
            <textarea
                id="address"
                name="address"
                rows="3"
                required
                placeholder="Alamat lengkap kantor / pabrik PT"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('address') border-rose-400 @enderror"
            >{{ old('address', $customer->address ?? '') }}</textarea>
            @error('address')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ route('customers.index') }}" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 sm:py-2.5">
            Batal
        </a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 sm:py-2.5" data-loading-text="Menyimpan...">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                <path d="M17 21v-8H7v8M7 3v5h8" />
            </svg>
            <span data-button-label>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Customer' }}</span>
        </button>
    </div>
</form>
