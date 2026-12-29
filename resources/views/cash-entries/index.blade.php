@extends('layouts.app')

@section('title', 'Kas In/Out')

@section('content')
    @php
        use App\Support\NumberInput;
        use Illuminate\Support\Carbon;

        $hasFilter = $filters['q'] !== ''
            || $filters['type'] !== ''
            || $filters['method'] !== ''
            || $filters['date_from'] !== ''
            || $filters['date_to'] !== '';
        $canManage = auth()->user()->canAccessFeature('payments.manage');
    @endphp

    <div class="mb-5 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-emerald-600">Keuangan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Kas In/Out</h1>
            <p class="mt-1.5 text-sm text-slate-500">Buku kas pemasukan dan pengeluaran kas/bank perusahaan. Saldo berjalan dihitung otomatis dari seluruh transaksi sesuai tanggal dan urutan input.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('cash-entries.export', array_filter($filters)) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                </svg>
                Export CSV
            </a>
            @if ($canManage)
                <a href="{{ route('cash-entries.create', ['type' => 'out']) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full border border-rose-300 bg-white px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:border-rose-400 hover:bg-rose-50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12l7 7 7-7" />
                    </svg>
                    Kas Keluar
                </a>
                <a href="{{ route('cash-entries.create', ['type' => 'in']) }}" class="inline-flex flex-shrink-0 items-center justify-center gap-2 rounded-full bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 19V5M5 12l7-7 7 7" />
                    </svg>
                    Kas Masuk
                </a>
            @endif
        </div>
    </div>

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Kas Masuk{{ $hasFilter ? ' (sesuai filter)' : '' }}</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-emerald-800">Rp {{ NumberInput::rupiah($summary['income']) }}</p>
            <p class="mt-0.5 text-xs text-emerald-700">Total penerimaan kas/bank</p>
        </div>
        <div class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-rose-600">Kas Keluar{{ $hasFilter ? ' (sesuai filter)' : '' }}</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums text-rose-800">Rp {{ NumberInput::rupiah($summary['expense']) }}</p>
            <p class="mt-0.5 text-xs text-rose-700">Total pengeluaran kas/bank</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Selisih{{ $hasFilter ? ' (sesuai filter)' : '' }}</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums {{ $summary['net'] < 0 ? 'text-rose-700' : 'text-slate-900' }}">Rp {{ NumberInput::rupiah($summary['net']) }}</p>
            <p class="mt-0.5 text-xs text-slate-500">{{ number_format($summary['count'], 0, ',', '.') }} transaksi tercatat</p>
        </div>
        <div class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">Saldo Kas Saat Ini</p>
            <p class="mt-1.5 text-xl font-semibold tabular-nums {{ $summary['current_balance'] < 0 ? 'text-rose-700' : 'text-sky-900' }}">Rp {{ NumberInput::rupiah($summary['current_balance']) }}</p>
            @if ($filters['date_from'] !== '')
                <p class="mt-0.5 text-xs text-sky-700">Saldo sebelum {{ Carbon::parse($filters['date_from'])->format('d/m/Y') }}: Rp {{ NumberInput::rupiah($summary['opening_balance']) }}</p>
            @else
                <p class="mt-0.5 text-xs text-sky-700">Seluruh transaksi (tanpa filter)</p>
            @endif
        </div>
    </div>

    {{-- Filter --}}
    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
        <form method="GET" action="{{ route('cash-entries.index') }}" class="grid gap-3 lg:grid-cols-12 lg:items-end" role="search">
            <div class="lg:col-span-3">
                <label for="filter-q" class="mb-1.5 block text-xs font-medium text-slate-600">Cari</label>
                <input
                    id="filter-q"
                    type="search"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="No. entri, keterangan, kategori, referensi..."
                    class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15"
                >
            </div>
            <div class="lg:col-span-2">
                <label for="filter-type" class="mb-1.5 block text-xs font-medium text-slate-600">Jenis Kas</label>
                <select id="filter-type" name="type" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Jenis</option>
                    @foreach ($types as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected($filters['type'] === $typeKey)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="filter-method" class="mb-1.5 block text-xs font-medium text-slate-600">Metode</label>
                <select id="filter-method" name="method" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
                    <option value="">Semua Metode</option>
                    @foreach ($methods as $methodKey => $methodLabel)
                        <option value="{{ $methodKey }}" @selected($filters['method'] === $methodKey)>{{ $methodLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="filter-date-from" class="mb-1.5 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="filter-date-from" type="date" name="date_from" value="{{ $filters['date_from'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="lg:col-span-2">
                <label for="filter-date-to" class="mb-1.5 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="filter-date-to" type="date" name="date_to" value="{{ $filters['date_to'] }}" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm tabular-nums text-slate-900 shadow-sm transition focus:border-emerald-500 focus:outline-none focus:ring-4 focus:ring-emerald-500/15">
            </div>
            <div class="flex items-center gap-2 lg:col-span-1 lg:justify-end">
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 lg:w-auto">Terapkan</button>
            </div>
            @if ($hasFilter)
                <div class="lg:col-span-12">
                    <a href="{{ route('cash-entries.index') }}" class="text-xs font-semibold text-emerald-700 hover:text-emerald-800">Reset semua filter &amp; tampilkan semua entri kas</a>
                </div>
            @endif
        </form>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Buku Kas</h2>
                <p class="mt-1 text-sm text-slate-500">Total {{ $entries->total() }} entri ditemukan. Saldo berjalan adalah saldo kas setelah transaksi tersebut diposting.</p>
            </div>
            <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-700"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Masuk</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-1 text-rose-700"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>Keluar</span>
            </div>
        </div>

        {{-- Kartu entri: mobile & tablet --}}
        <div class="divide-y divide-slate-100 bg-white lg:hidden">
            @forelse ($entries as $entry)
                @php
                    $runningBalance = $runningBalances[$entry->id] ?? 0.0;
                @endphp
                <div class="p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $entry->typeBadgeClass() }}">{{ $entry->typeLabel() }}</span>
                                @if ($entry->category)
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $entry->category }}</span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-sm font-semibold text-slate-900">{{ $entry->description }}</p>
                            <p class="mt-1 break-all font-mono text-[11px] text-slate-500">{{ $entry->entry_no }}</p>
                        </div>
                        <p class="flex-shrink-0 text-right text-base font-semibold tabular-nums {{ $entry->isIn() ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $entry->isIn() ? '+' : '−' }} Rp {{ NumberInput::rupiah($entry->amount) }}
                        </p>
                    </div>

                    <div class="mt-3 grid grid-cols-2 gap-2 text-xs text-slate-500">
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Tanggal</p>
                            <p class="mt-0.5 font-semibold tabular-nums text-slate-700">{{ $entry->entry_date->format('d/m/Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Metode / Bank</p>
                            <p class="mt-0.5 font-semibold text-slate-700">{{ $entry->methodLabel() }}@if ($entry->bank_code) &middot; {{ $entry->bankLabel() }}@endif</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Saldo Berjalan</p>
                            <p class="mt-0.5 font-semibold tabular-nums {{ $runningBalance < 0 ? 'text-rose-700' : 'text-slate-800' }}">Rp {{ NumberInput::rupiah($runningBalance) }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] uppercase tracking-wide text-slate-400">Referensi</p>
                            <p class="mt-0.5 break-all font-mono text-[11px] font-semibold text-slate-600">{{ $entry->reference_no ?: '—' }}</p>
                        </div>
                    </div>

                    @if ($entry->note)
                        <p class="mt-2 whitespace-pre-line rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $entry->note }}</p>
                    @endif

                    @if ($canManage)
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <a href="{{ route('cash-entries.edit', $entry) }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50">Edit</a>
                            <form method="POST" action="{{ route('cash-entries.destroy', $entry) }}" data-submit-guard data-confirm="Hapus entri kas {{ $entry->entry_no }} ({{ $entry->typeLabel() }} Rp {{ NumberInput::rupiah($entry->amount) }})? Saldo berjalan akan dihitung ulang." data-loading-text="Menghapus...">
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
                    <p class="text-sm font-medium text-slate-700">Belum ada entri kas{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                    <p class="mt-1 text-xs text-slate-500">
                        @if ($hasFilter)
                            Coba ubah filter atau <a href="{{ route('cash-entries.index') }}" class="font-semibold text-emerald-700">reset filter</a>.
                        @elseif ($canManage)
                            Klik <a href="{{ route('cash-entries.create', ['type' => 'in']) }}" class="font-semibold text-emerald-700">Kas Masuk</a> atau <a href="{{ route('cash-entries.create', ['type' => 'out']) }}" class="font-semibold text-rose-700">Kas Keluar</a> untuk mulai mencatat.
                        @else
                            Belum ada transaksi kas yang dicatat.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Tabel entri: desktop --}}
        <div class="hidden overflow-x-auto lg:block">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 sm:px-6">Tanggal</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">No. Entri / Jenis</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Keterangan</th>
                        <th scope="col" class="px-5 py-3 sm:px-6">Metode / Bank</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Masuk</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Keluar</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Saldo</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($entries as $entry)
                        @php
                            $runningBalance = $runningBalances[$entry->id] ?? 0.0;
                        @endphp
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 tabular-nums text-slate-600 sm:px-6">{{ $entry->entry_date->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 sm:px-6">
                                <span class="font-mono text-[11px] font-semibold text-slate-700">{{ $entry->entry_no }}</span>
                                <div class="mt-1">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $entry->typeBadgeClass() }}">{{ $entry->typeLabel() }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 sm:px-6">
                                <p class="font-medium text-slate-900">{{ $entry->description }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    @if ($entry->category){{ $entry->category }}@else<span class="text-slate-400">Tanpa kategori</span>@endif
                                    @if ($entry->reference_no)
                                        &middot; <span class="font-mono text-[11px]">{{ $entry->reference_no }}</span>
                                    @endif
                                </p>
                                @if ($entry->note)
                                    <p class="mt-1 max-w-xs whitespace-pre-line text-xs text-slate-400">{{ $entry->note }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-xs text-slate-600 sm:px-6">
                                <p class="font-semibold text-slate-800">{{ $entry->methodLabel() }}</p>
                                <p class="mt-0.5">{{ $entry->bank_code ? $entry->bankLabel() : '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $entry->isIn() ? 'text-emerald-700' : 'text-slate-300' }}">
                                {{ $entry->isIn() ? 'Rp '.NumberInput::rupiah($entry->amount) : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $entry->isIn() ? 'text-slate-300' : 'text-rose-700' }}">
                                {{ $entry->isIn() ? '—' : 'Rp '.NumberInput::rupiah($entry->amount) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right font-semibold tabular-nums sm:px-6 {{ $runningBalance < 0 ? 'text-rose-700' : 'text-slate-900' }}">
                                Rp {{ NumberInput::rupiah($runningBalance) }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right sm:px-6">
                                @if ($canManage)
                                    <div class="inline-flex items-center gap-3">
                                        <a href="{{ route('cash-entries.edit', $entry) }}" class="font-semibold text-slate-600 transition hover:text-slate-800">Edit</a>
                                        <form method="POST" action="{{ route('cash-entries.destroy', $entry) }}" data-submit-guard data-confirm="Hapus entri kas {{ $entry->entry_no }} ({{ $entry->typeLabel() }} Rp {{ NumberInput::rupiah($entry->amount) }})? Saldo berjalan akan dihitung ulang." data-loading-text="Menghapus...">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-rose-600 transition hover:text-rose-700" data-loading-text="Menghapus...">
                                                <span data-button-label>Hapus</span>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center">
                                <p class="text-sm font-medium text-slate-700">Belum ada entri kas{{ $hasFilter ? ' yang cocok dengan filter' : '' }}.</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($hasFilter)
                                        Coba ubah filter atau <a href="{{ route('cash-entries.index') }}" class="font-semibold text-emerald-700">reset filter</a>.
                                    @elseif ($canManage)
                                        Klik <a href="{{ route('cash-entries.create', ['type' => 'in']) }}" class="font-semibold text-emerald-700">Kas Masuk</a> atau <a href="{{ route('cash-entries.create', ['type' => 'out']) }}" class="font-semibold text-rose-700">Kas Keluar</a> untuk mulai mencatat.
                                    @else
                                        Belum ada transaksi kas yang dicatat.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($entries->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $entries->links() }}
            </div>
        @endif
    </div>
@endsection
