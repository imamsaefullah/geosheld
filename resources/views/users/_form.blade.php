@php
    $isEdit = isset($user);
    $action = $isEdit ? route('users.update', $user) : route('users.store');
    $selectedRole = old('role', $user->role ?? \App\Models\User::ROLE_ADMIN);
    $selectedFeatures = old('features', $isEdit ? $user->features->pluck('code')->all() : []);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5" data-submit-guard data-loading-text="Menyimpan...">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($isEdit && $user->is(auth()->user()))
        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 4 3 20h18L12 4Zm0 6v4m0 3h.01" />
            </svg>
            <p>Ini adalah akun Anda sendiri. Role superadmin tidak dapat diturunkan dari halaman ini untuk mencegah kehilangan akses.</p>
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-800">Nama Pengguna <span class="text-rose-500">*</span></label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $user->name ?? '') }}"
                required
                placeholder="Contoh: Budi Santoso"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('name') border-rose-400 @enderror"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="mb-1.5 block text-sm font-medium text-slate-800">Email <span class="text-rose-500">*</span></label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $user->email ?? '') }}"
                required
                placeholder="nama@sanchuan.co.id"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('email') border-rose-400 @enderror"
            >
            @error('email')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="role" class="mb-1.5 block text-sm font-medium text-slate-800">Role <span class="text-rose-500">*</span></label>
            <select
                id="role"
                name="role"
                required
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('role') border-rose-400 @enderror"
            >
                <option value="admin" @selected($selectedRole === \App\Models\User::ROLE_ADMIN)>Admin — akses sesuai checklist fitur</option>
                <option value="superadmin" @selected($selectedRole === \App\Models\User::ROLE_SUPERADMIN)>Superadmin — akses penuh ke semua fitur</option>
            </select>
            <p class="mt-1.5 text-xs text-slate-500">Hak akses admin diatur per pengguna oleh superadmin melalui checklist di bawah ini atau menu Checklist Fitur Admin.</p>
            @error('role')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-sm font-medium text-slate-800">
                Kata Sandi @if (! $isEdit)<span class="text-rose-500">*</span>@endif
            </label>
            <input
                id="password"
                name="password"
                type="password"
                @if (! $isEdit) required @endif
                autocomplete="new-password"
                placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15 @error('password') border-rose-400 @enderror"
            >
            @if ($isEdit)
                <p class="mt-1.5 text-xs text-slate-500">Biarkan kosong jika kata sandi tidak ingin diubah.</p>
            @endif
            @error('password')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-1.5 block text-sm font-medium text-slate-800">Konfirmasi Kata Sandi</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                @if (! $isEdit) required @endif
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
            >
        </div>
    </div>

    <div id="user-feature-section" class="{{ $selectedRole === \App\Models\User::ROLE_SUPERADMIN ? 'hidden' : '' }} rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Hak Akses Fitur (Role Admin)</h2>
            <p class="mt-1 text-xs text-slate-500">Centang fitur yang boleh diakses pengguna ini. Superadmin selalu memiliki akses penuh.</p>
            @error('features')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
            @error('features.*')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-4 grid gap-4 md:grid-cols-2">
            @foreach ($features as $group => $groupFeatures)
                <fieldset class="rounded-xl border border-slate-200 bg-white p-4">
                    <legend class="px-1 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $group }}</legend>
                    <div class="space-y-3">
                        @foreach ($groupFeatures as $feature)
                            <label class="flex cursor-pointer items-start gap-2.5">
                                <input
                                    type="checkbox"
                                    name="features[]"
                                    value="{{ $feature->code }}"
                                    @checked(in_array($feature->code, $selectedFeatures, true))
                                    class="mt-0.5 h-4 w-4 flex-shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500"
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-slate-800">{{ $feature->name }}</span>
                                    <span class="block font-mono text-[11px] text-slate-400">{{ $feature->code }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 sm:py-2.5">
            Batal
        </a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-5 py-3 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700 sm:py-2.5" data-loading-text="Menyimpan...">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z" />
                <path d="M17 21v-8H7v8M7 3v5h8" />
            </svg>
            <span data-button-label>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' }}</span>
        </button>
    </div>
</form>

<script>
    (function () {
        const roleSelect = document.getElementById('role');
        const featureSection = document.getElementById('user-feature-section');

        if (!roleSelect || !featureSection) {
            return;
        }

        function toggleFeatureSection() {
            featureSection.classList.toggle('hidden', roleSelect.value !== 'admin');
        }

        roleSelect.addEventListener('change', toggleFeatureSection);
        toggleFeatureSection();
    })();
</script>
