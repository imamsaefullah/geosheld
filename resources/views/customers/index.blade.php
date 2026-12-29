@extends('layouts.app')

@section('title', 'Master Customer')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Master Data</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Master Customer</h1>
            <p class="mt-1.5 text-sm text-slate-500">Kelola data PT customer beserta NPWP dan alamat untuk pencatatan mutasi stok.</p>
        </div>
        @if (auth()->user()->canAccessFeature('customers.manage'))
            <a href="{{ route('customers.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 5v14M5 12h14" />
                </svg>
                Tambah Customer
            </a>
        @endif
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Customer</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $customers->total() }} customer ditemukan.</p>
            </div>
            <form method="GET" action="{{ route('customers.index') }}" class="flex w-full gap-2 sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-3.5-3.5" />
                    </svg>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama PT atau NPWP..." class="block w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15">
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Cari</button>
            </form>
        </div>

        {{-- Kartu customer: tampilan mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($customers as $customer)
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $customer->name }}</p>
                            <p class="mt-0.5 font-mono text-xs tabular-nums text-slate-500">{{ $customer->npwp }}</p>
                        </div>
                        <span class="inline-flex flex-shrink-0 items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-600">
                            {{ number_format($customer->movements_count, 0, ',', '.') }} transaksi
                        </span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">{{ $customer->address }}</p>
                    @if (auth()->user()->canAccessFeature('customers.manage'))
                        <div class="mt-3 flex items-center gap-2">
                            <a href="{{ route('customers.edit', $customer) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-submit-guard data-confirm="Hapus customer {{ $customer->name }}? Riwayat mutasinya akan tetap tersimpan." data-loading-text="Menghapus...">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center justify-center rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:border-rose-300 hover:bg-rose-50" data-loading-text="Menghapus...">
                                    <span data-button-label>Hapus</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-5 py-10 text-center sm:px-6">
                    <p class="text-sm font-medium text-slate-700">Belum ada customer{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($search !== '')
                            Coba kata kunci lain atau <a href="{{ route('customers.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                        @elseif (auth()->user()->canAccessFeature('customers.manage'))
                            Klik <a href="{{ route('customers.create') }}" class="font-semibold text-sky-700">Tambah Customer</a> untuk memulai.
                        @else
                            Hubungi superadmin untuk menambahkan data customer.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Tabel customer: tampilan desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Nama PT</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">NPWP</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Alamat</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Transaksi</th>
                        @if (auth()->user()->canAccessFeature('customers.manage'))
                            <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($customers as $customer)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ $customer->name }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs tabular-nums text-slate-600 sm:px-6">{{ $customer->npwp }}</td>
                            <td class="max-w-md px-5 py-3.5 text-slate-500 sm:px-6">
                                <span class="line-clamp-2">{{ $customer->address }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums text-slate-900 sm:px-6">{{ number_format($customer->movements_count, 0, ',', '.') }}</td>
                            @if (auth()->user()->canAccessFeature('customers.manage'))
                                <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('customers.edit', $customer) }}" class="font-semibold text-sky-700 transition hover:text-sky-800">Edit</a>
                                        <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-submit-guard data-confirm="Hapus customer {{ $customer->name }}? Riwayat mutasinya akan tetap tersimpan." data-loading-text="Menghapus...">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-rose-600 transition hover:text-rose-700" data-loading-text="Menghapus...">
                                                <span data-button-label>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->canAccessFeature('customers.manage') ? 5 : 4 }}" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada customer{{ $search !== '' ? ' yang cocok dengan pencarian' : '' }}.</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($search !== '')
                                        Coba kata kunci lain atau <a href="{{ route('customers.index') }}" class="font-semibold text-sky-700">reset pencarian</a>.
                                    @elseif (auth()->user()->canAccessFeature('customers.manage'))
                                        Klik <a href="{{ route('customers.create') }}" class="font-semibold text-sky-700">Tambah Customer</a> untuk memulai.
                                    @else
                                        Hubungi superadmin untuk menambahkan data customer.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $customers->links() }}
            </div>
        @endif
    </div>
@endsection
