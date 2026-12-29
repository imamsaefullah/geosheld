@extends('layouts.app')

@section('title', 'Catat Pembayaran')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-6">
            <a href="{{ route('payments.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-emerald-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Pembayaran
            </a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Catat Pembayaran</h1>
            <p class="mt-1.5 text-sm text-slate-500">Pembayaran dapat dicatat lebih dulu sebagai kredit customer, lalu dialokasikan ke Invoice/PI saat dokumen terbit. Pembayaran tidak mengubah stok barang.</p>
        </div>

        @if (! empty($prefillError))
            <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700" role="alert">
                {{ $prefillError }}
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @include('payments._form', [
                'customers' => $customers,
                'nextPaymentNo' => $nextPaymentNo,
                'targets' => $targets,
                'prefill' => $prefill,
                'prefillNotice' => $prefillNotice,
            ])
        </div>
    </div>
@endsection
