@extends('layouts.app')

@section('title', 'Management User')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Superadmin</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Management User</h1>
            <p class="mt-1.5 text-sm text-slate-500">Kelola akun superadmin dan admin beserta hak aksesnya.</p>
        </div>
        <a href="{{ route('users.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14" />
            </svg>
            Tambah Pengguna
        </a>
    </div>

    <div class="mb-6 flex items-start gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3.5 text-sm text-sky-800">
        <svg class="mt-0.5 h-5 w-5 flex-shrink-0 text-sky-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v5M12 16h.01" />
        </svg>
        <p>Superadmin memiliki akses penuh ke seluruh fitur. Hak akses setiap admin diatur tersendiri oleh superadmin melalui <a href="{{ route('features.index') }}" class="font-semibold underline decoration-sky-400 underline-offset-2">Checklist Fitur Admin</a> atau tombol <span class="font-semibold">Atur akses</span> pada akun admin.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Pengguna</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $users->total() }} pengguna &middot; {{ $superAdminCount }} superadmin.</p>
            </div>
            <form method="GET" action="{{ route('users.index') }}" class="flex w-full gap-2 sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-3.5-3.5" />
                    </svg>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama atau email..." class="block w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Cari</button>
            </form>
        </div>

        {{-- Kartu pengguna: tampilan mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($users as $user)
                <div class="p-4 sm:p-5">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-600">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                                @if ($user->is(auth()->user()))
                                    <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700">Anda</span>
                                @endif
                            </div>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                            @if ($user->isAdmin())
                                <a href="{{ route('features.index', ['user' => $user->id]) }}" class="mt-1.5 inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-700 transition hover:bg-sky-100">
                                    <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                    </svg>
                                    {{ $user->features_count }} fitur aktif &middot; Atur akses
                                </a>
                            @else
                                <p class="mt-1.5 text-[11px] font-medium text-violet-600">Akses penuh ke semua fitur</p>
                            @endif
                        </div>
                        @if ($user->isSuperAdmin())
                            <span class="inline-flex flex-shrink-0 items-center gap-1.5 rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-violet-500"></span>
                                Superadmin
                            </span>
                        @else
                            <span class="inline-flex flex-shrink-0 items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                Admin
                            </span>
                        @endif
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3">
                        <p class="text-xs tabular-nums text-slate-400">Dibuat {{ $user->created_at?->format('d/m/Y') ?? '—' }}</p>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>

                            @if ($user->is(auth()->user()))
                                <span class="px-1 text-xs text-slate-400">Akun aktif</span>
                            @else
                                <form method="POST" action="{{ route('users.destroy', $user) }}" data-submit-guard data-confirm="Hapus pengguna {{ $user->name }}? Tindakan ini tidak dapat dibatalkan." data-loading-text="Menghapus...">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                                        <span data-button-label>Hapus</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Belum ada pengguna{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($search !== '')
                            Coba kata kunci lain atau <a href="{{ route('users.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                        @else
                            Klik <a href="{{ route('users.create') }}" class="font-semibold text-sky-700">Tambah Pengguna</a> untuk memulai.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Tabel pengguna: tampilan desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Pengguna</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Role</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Hak Akses</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Dibuat</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($users as $user)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-slate-600">
                                        {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium text-slate-900">
                                            {{ $user->name }}
                                            @if ($user->is(auth()->user()))
                                                <span class="ml-1 rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-semibold text-sky-700">Anda</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                @if ($user->isSuperAdmin())
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-violet-500"></span>
                                        Superadmin
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        Admin
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                @if ($user->isAdmin())
                                    <a href="{{ route('features.index', ['user' => $user->id]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-sky-700 transition hover:text-sky-800">
                                        <span class="tabular-nums">{{ $user->features_count }} fitur aktif</span>
                                        <span class="text-xs font-medium text-slate-400">· Atur</span>
                                    </a>
                                @else
                                    <span class="text-sm text-violet-600">Semua fitur</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-500 sm:px-6">{{ $user->created_at?->format('d/m/Y') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('users.edit', $user) }}" class="font-semibold text-sky-700 transition hover:text-sky-800">Edit</a>

                                    @if ($user->is(auth()->user()))
                                        <span class="text-xs text-slate-400">Akun aktif</span>
                                    @else
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" data-submit-guard data-confirm="Hapus pengguna {{ $user->name }}? Tindakan ini tidak dapat dibatalkan." data-loading-text="Menghapus...">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-rose-600 transition hover:text-rose-700" data-loading-text="Menghapus...">
                                                <span data-button-label>Hapus</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada pengguna{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($search !== '')
                                        Coba kata kunci lain atau <a href="{{ route('users.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                                    @else
                                        Klik <a href="{{ route('users.create') }}" class="font-semibold text-sky-700">Tambah Pengguna</a> untuk memulai.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
