@extends('layouts.app')

@section('title', 'Checklist Fitur Admin')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Superadmin</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Checklist Fitur Admin</h1>
            <p class="mt-1.5 text-sm text-slate-500">Atur fitur dan tugas yang boleh diakses oleh masing-masing akun admin.</p>
        </div>
        <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">
            Management User
        </a>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-violet-200 bg-violet-50 px-4 py-3.5 text-sm text-violet-800">
        <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-violet-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3 4 7v5c0 4.4 3.4 8 8 9 4.6-1 8-4.6 8-9V7l-8-4Z" />
            <path d="m9 12 2 2 4-4" />
        </svg>
        <p>Hak akses sekarang diatur <strong class="font-semibold">per pengguna admin</strong>, jadi setiap admin bisa memiliki tugas berbeda. Superadmin selalu memiliki akses ke seluruh fitur dan tidak terpengaruh checklist ini.</p>
    </div>

    @if ($adminUsers->isEmpty())
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
            </span>
            <p class="mt-4 text-sm font-semibold text-slate-800">Belum ada pengguna dengan role admin.</p>
            <p class="mt-1 text-sm text-slate-500">Tambahkan pengguna admin terlebih dahulu untuk mengatur checklist fiturnya.</p>
            <a href="{{ route('users.create') }}" class="mt-4 inline-flex items-center justify-center rounded-full bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-700">
                Tambah Pengguna
            </a>
        </div>
    @else
        <section aria-labelledby="choose-admin-heading" class="mb-6">
            <div class="mb-3">
                <h2 id="choose-admin-heading" class="text-sm font-semibold text-slate-900">1. Pilih pengguna admin</h2>
                <p class="mt-0.5 text-xs text-slate-500">Klik akun admin untuk melihat dan mengubah checklist miliknya.</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($adminUsers as $adminUser)
                    @php $isSelected = $selectedUser && $selectedUser->is($adminUser); @endphp
                    <a
                        href="{{ route('features.index', ['user' => $adminUser->id]) }}"
                        @if ($isSelected) aria-current="true" @endif
                        class="flex items-center gap-3 rounded-2xl border px-4 py-3.5 shadow-sm transition {{ $isSelected ? 'border-sky-500 bg-sky-50 ring-2 ring-sky-500/20' : 'border-slate-200 bg-white hover:border-sky-300 hover:bg-slate-50' }}"
                    >
                        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full text-sm font-semibold {{ $isSelected ? 'bg-sky-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                            {{ strtoupper(mb_substr($adminUser->name, 0, 1)) }}
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold text-slate-900">{{ $adminUser->name }}</span>
                            <span class="block truncate text-xs text-slate-500">{{ $adminUser->email }}</span>
                            <span class="mt-1.5 inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums {{ $adminUser->features_count > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $adminUser->features_count }} fitur aktif
                            </span>
                        </span>
                        @if ($isSelected)
                            <span class="inline-flex flex-shrink-0 items-center gap-1 rounded-full bg-sky-600 px-2.5 py-1 text-[11px] font-semibold text-white">
                                <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 12 5 5L20 7" />
                                </svg>
                                Dipilih
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>

        <form method="POST" action="{{ route('features.update') }}" data-submit-guard data-loading-text="Menyimpan...">
            @csrf
            @method('PUT')
            <input type="hidden" name="user_id" value="{{ $selectedUser->id }}">

            <div class="mb-4 flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">2. Checklist untuk</p>
                    <p class="mt-1 truncate text-base font-semibold text-slate-900">{{ $selectedUser->name }}</p>
                    <p class="truncate text-sm text-slate-500">{{ $selectedUser->email }}</p>
                </div>
                <div class="flex flex-shrink-0 flex-wrap gap-2">
                    <button type="button" data-feature-toggle="all" class="rounded-full border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:bg-slate-50">Pilih semua</button>
                    <button type="button" data-feature-toggle="none" class="rounded-full border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:bg-slate-50">Kosongkan</button>
                </div>
            </div>

            @php $checkedCodes = old('features', $selectedCodes); @endphp

            <div class="space-y-5">
                @foreach ($features as $group => $groupFeatures)
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <h3 class="text-base font-semibold text-slate-900">{{ $group }}</h3>
                            <p class="mt-1 text-sm text-slate-500">{{ $groupFeatures->count() }} fitur dalam kelompok ini.</p>
                        </div>

                        <div class="divide-y divide-slate-100">
                            @foreach ($groupFeatures as $feature)
                                @php $isChecked = in_array($feature->code, $checkedCodes, true); @endphp
                                <label for="feature-{{ $feature->id }}" class="flex cursor-pointer items-start gap-3.5 px-4 py-4 transition hover:bg-slate-50/70 sm:px-6">
                                    <input
                                        id="feature-{{ $feature->id }}"
                                        type="checkbox"
                                        name="features[]"
                                        value="{{ $feature->code }}"
                                        @checked($isChecked)
                                        data-feature-checkbox
                                        data-feature-requires="{{ ['items.manage' => 'items.view', 'customers.manage' => 'customers.view', 'productions.create' => 'productions.view', 'movements.create' => 'movements.view', 'invoices.manage' => 'invoices.view'][$feature->code] ?? '' }}"
                                        class="mt-0.5 h-5 w-5 flex-shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                                    >
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-slate-900">{{ $feature->name }}</span>
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] text-slate-500">{{ $feature->code }}</span>
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $isChecked ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}" data-feature-state>
                                                {{ $isChecked ? 'Diizinkan' : 'Tidak aktif' }}
                                            </span>
                                        </span>
                                        @if ($feature->description)
                                            <span class="mt-1.5 block text-sm leading-relaxed text-slate-500">{{ $feature->description }}</span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-6 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <p class="text-xs text-slate-500">Fitur kelola dan pencatatan mutasi otomatis mengaktifkan fitur lihat sebagai prasyarat. Perubahan hanya berlaku untuk <span class="font-semibold text-slate-700">{{ $selectedUser->name }}</span>.</p>
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 sm:w-auto sm:py-2.5" data-loading-text="Menyimpan...">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                        <path d="M17 21v-8H7v8M7 3v5h8" />
                    </svg>
                    <span data-button-label>Simpan Checklist</span>
                </button>
            </div>
        </form>

        <script>
            (function () {
                const checkboxes = Array.from(document.querySelectorAll('[data-feature-checkbox]'));
                const byCode = {};

                checkboxes.forEach(function (checkbox) {
                    byCode[checkbox.value] = checkbox;
                });

                function syncState(checkbox) {
                    const label = checkbox.closest('label');

                    if (!label) {
                        return;
                    }

                    const state = label.querySelector('[data-feature-state]');

                    if (!state) {
                        return;
                    }

                    state.textContent = checkbox.checked ? 'Diizinkan' : 'Tidak aktif';
                    state.classList.toggle('bg-emerald-50', checkbox.checked);
                    state.classList.toggle('text-emerald-700', checkbox.checked);
                    state.classList.toggle('bg-slate-100', !checkbox.checked);
                    state.classList.toggle('text-slate-500', !checkbox.checked);
                }

                document.querySelectorAll('[data-feature-toggle]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        const shouldCheck = button.dataset.featureToggle === 'all';

                        checkboxes.forEach(function (checkbox) {
                            checkbox.checked = shouldCheck;
                            syncState(checkbox);
                        });
                    });
                });

                checkboxes.forEach(function (checkbox) {
                    checkbox.addEventListener('change', function () {
                        if (checkbox.checked && checkbox.dataset.featureRequires) {
                            const requirement = byCode[checkbox.dataset.featureRequires];

                            if (requirement && !requirement.checked) {
                                requirement.checked = true;
                                syncState(requirement);
                            }
                        }

                        syncState(checkbox);
                    });
                });
            })();
        </script>
    @endif
@endsection
