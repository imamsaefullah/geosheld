@extends('layouts.app')

@section('title', 'Import Mutasi Bank CSV')

@section('content')
    @php
        $importResult = session('import_result');
        $columnNotes = [
            'tanggal' => ['Wajib', 'Tanggal mutasi/pembayaran. Format YYYY-MM-DD atau DD/MM/YYYY (mis. 2026-12-28 atau 28/12/2026).'],
            'nama_customer' => ['Wajib*', 'Nama customer/pengirim. Boleh dikosongkan bila no_invoice atau no_pi diisi — nama akan diambil dari dokumen.'],
            'jumlah' => ['Wajib*', 'Nominal masuk. Format Indonesia (1.500.000 atau 1.500.000,00) maupun angka biasa (1500000).'],
            'bank' => ['Opsional', 'Bank sumber mutasi: bca, bni, mandiri, bri, lainnya (atau nama bank: BCA, BNI, Mandiri, BRI). Kosong = tanpa bank.'],
            'metode' => ['Opsional', 'transfer, tunai, giro, lainnya. Kosong = transfer.'],
            'referensi' => ['Opsional', 'Nomor referensi/slip mutasi bank. Referensi + tanggal + nominal yang sama akan ditolak sebagai duplikat.'],
            'no_pembayaran' => ['Opsional', 'Nomor pembayaran internal. Kosong = dibuat otomatis (format NNN/PAY/SCPD/ROMAN/TAHUN).'],
            'catatan' => ['Opsional', 'Keterangan/uraian mutasi.'],
            'no_invoice' => ['Opsional', 'Nomor Invoice yang akan dibayar. Pembayaran otomatis dialokasikan ke invoice tersebut (maksimal sebesar sisa tagihan).'],
            'no_pi' => ['Opsional', 'Nomor PI yang akan dibayar (bila belum/tanpa invoice). Otomatis dialokasikan ke PI. Tidak boleh diisi bersamaan dengan no_invoice.'],
        ];
    @endphp

    <div class="mx-auto max-w-5xl">
        <div class="mb-6">
            <a href="{{ route('payments.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-emerald-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Pembayaran
            </a>
            <span class="mt-3 block text-xs font-semibold uppercase tracking-widest text-emerald-600">Keuangan</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Import Mutasi Bank CSV</h1>
            <p class="mt-1.5 text-sm text-slate-500">Unggah mutasi rekening (CSV) berisi tanggal, nominal, dan nomor invoice. Setiap baris yang valid langsung tercatat sebagai pembayaran dan tersambung (teralokasi) ke Invoice atau PI tujuan. Import tidak mengubah stok barang.</p>
        </div>

        @if (is_array($importResult))
            @php
                $hasFailures = $importResult['failed'] > 0;
                $hasWarnings = $importResult['warning_count'] > 0;
            @endphp
            <div class="mb-6 rounded-2xl border {{ $hasFailures ? 'border-amber-200 bg-amber-50/70' : 'border-emerald-200 bg-emerald-50/70' }} p-5 shadow-sm">
                <h2 class="text-base font-semibold {{ $hasFailures ? 'text-amber-900' : 'text-emerald-900' }}">Hasil Import CSV</h2>
                <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border border-white/70 bg-white/80 px-3 py-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Baris</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-slate-900">{{ number_format($importResult['total_rows'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-white/70 bg-white/80 px-3 py-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-emerald-600">Berhasil</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-emerald-800">{{ number_format($importResult['imported'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-white/70 bg-white/80 px-3 py-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Mutasi Keluar Dilewati</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-slate-700">{{ number_format($importResult['skipped'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rounded-xl border border-white/70 bg-white/80 px-3 py-2.5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-rose-500">Gagal</p>
                        <p class="mt-0.5 text-lg font-semibold tabular-nums text-rose-700">{{ number_format($importResult['failed'], 0, ',', '.') }}</p>
                    </div>
                </div>

                @if ($importResult['created'] !== [])
                    <div class="mt-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor Pembayaran Tersimpan</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @foreach ($importResult['created'] as $createdNo)
                                <span class="inline-flex items-center rounded-full bg-white px-2.5 py-1 font-mono text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200">{{ $createdNo }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($hasFailures)
                    <div class="mt-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-rose-600">Baris Gagal (perbaiki lalu unggah ulang)</p>
                        <ul class="mt-1.5 space-y-1.5">
                            @foreach ($importResult['errors'] as $error)
                                <li class="rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs text-rose-800">
                                    <span class="font-semibold">Baris {{ $error['line'] }}:</span> {{ $error['message'] }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($hasWarnings)
                    <div class="mt-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Catatan / Peringatan</p>
                        <ul class="mt-1.5 space-y-1.5">
                            @foreach ($importResult['warnings'] as $warning)
                                <li class="rounded-xl border border-amber-200 bg-white px-3 py-2 text-xs text-amber-800">
                                    <span class="font-semibold">Baris {{ $warning['line'] }}:</span> {{ $warning['message'] }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($importResult['imported'] > 0)
                    <div class="mt-4">
                        <a href="{{ route('payments.index') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">Lihat Daftar Pembayaran</a>
                    </div>
                @endif
            </div>
        @endif

        <div class="grid gap-5 lg:grid-cols-5">
            {{-- Form upload --}}
            <div class="lg:col-span-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">Unggah File CSV</h2>
                    <p class="mt-1 text-sm text-slate-500">Gunakan template agar nama kolom sesuai. File maksimal 5 MB dan 2.000 baris data.</p>

                    <form method="POST" action="{{ route('payments.import.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4" data-submit-guard data-loading-text="Mengimpor...">
                        @csrf
                        <div>
                            <label for="import-file" class="mb-1.5 block text-xs font-medium text-slate-600">File CSV Mutasi Bank</label>
                            <input
                                id="import-file"
                                type="file"
                                name="file"
                                accept=".csv,.txt,text/csv,text/plain"
                                required
                                class="block w-full cursor-pointer rounded-xl border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-3 file:cursor-pointer file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-emerald-500/15"
                            >
                            @error('file')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition hover:bg-emerald-700" data-loading-text="Mengimpor...">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 16V4M7 9l5-5 5 5M4 20h16" />
                            </svg>
                            <span data-button-label>Import Sekarang</span>
                        </button>

                        <p class="text-[11px] leading-relaxed text-slate-500">Baris yang gagal tidak menghentikan baris lain. Baris dengan referensi, tanggal, dan nominal yang sama dengan data yang sudah ada otomatis ditolak agar mutasi tidak tercatat dua kali.</p>
                    </form>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <a href="{{ route('payments.import.template') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 4v12M7 11l5 5 5-5M4 20h16" />
                            </svg>
                            Unduh Template CSV
                        </a>
                        <p class="mt-2 text-center text-[11px] text-slate-500">Template berisi baris header kosong siap diisi.</p>
                    </div>
                </div>
            </div>

            {{-- Panduan kolom --}}
            <div class="lg:col-span-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <h2 class="text-base font-semibold text-slate-900">Format Kolom CSV</h2>
                    <p class="mt-1 text-sm text-slate-500">Kolom wajib: <span class="font-semibold text-slate-700">tanggal</span>, <span class="font-semibold text-slate-700">jumlah</span>, serta <span class="font-semibold text-slate-700">nama_customer</span> atau <span class="font-semibold text-slate-700">no_invoice</span>/<span class="font-semibold text-slate-700">no_pi</span>. Nama kolom juga dikenali dalam bahasa Inggris (mis. <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">date</code>, <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">amount</code>, <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">invoice_no</code>).</p>

                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th scope="col" class="px-3 py-2">Kolom</th>
                                    <th scope="col" class="px-3 py-2">Status</th>
                                    <th scope="col" class="px-3 py-2">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($templateHeaders as $header)
                                    <tr class="align-top">
                                        <td class="whitespace-nowrap px-3 py-2.5 font-mono text-[11px] font-semibold text-emerald-700">{{ $header }}</td>
                                        <td class="whitespace-nowrap px-3 py-2.5">
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ str_starts_with($columnNotes[$header][0] ?? '', 'Wajib') ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }}">{{ $columnNotes[$header][0] ?? 'Opsional' }}</span>
                                        </td>
                                        <td class="px-3 py-2.5 leading-relaxed text-slate-600">{{ $columnNotes[$header][1] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-5 rounded-xl border border-sky-200 bg-sky-50/70 px-4 py-3 text-xs leading-relaxed text-sky-900">
                        <p class="font-semibold">Cara menyambungkan mutasi ke Invoice</p>
                        <p class="mt-1">Isi kolom <span class="font-mono font-semibold">no_invoice</span> dengan nomor invoice persis seperti yang tampil di aplikasi (contoh: <span class="font-mono font-semibold">INV-001</span>). Sistem mencocokkan invoice, mengambil nama customer dari invoice bila kolom nama kosong, lalu mengalokasikan pembayaran sebesar sisa tagihan invoice (maksimal sebesar nominal mutasi). Kelebihan nominal otomatis tersimpan sebagai kredit customer dan dapat dialokasikan ke dokumen lain.</p>
                        <p class="mt-1.5">Bila invoice sudah lunas atau nomornya tidak ditemukan, pembayaran tetap tersimpan tanpa alokasi dan muncul peringatan pada hasil import.</p>
                    </div>

                    <div class="mt-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Contoh Isi CSV</p>
                        <div class="mt-2 overflow-x-auto rounded-xl border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-[11px]">
                                <thead class="bg-slate-50 text-left font-semibold text-slate-500">
                                    <tr>
                                        @foreach ($templateHeaders as $header)
                                            <th scope="col" class="whitespace-nowrap px-2.5 py-2 font-mono">{{ $header }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($sampleRows as $sampleRow)
                                        <tr>
                                            @foreach ($templateHeaders as $header)
                                                <td class="whitespace-nowrap px-2.5 py-2 text-slate-600">{{ $sampleRow[$header] !== '' ? $sampleRow[$header] : '—' }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="mt-2 text-[11px] text-slate-500">Baris contoh di atas hanya ilustrasi; template yang diunduh berisi header saja.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
