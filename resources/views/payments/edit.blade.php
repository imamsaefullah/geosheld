@extends('layouts.app')

@section('title', 'Edit Pembayaran')

@section('content')
    <div class="mx-auto max-w-4xl">
        <div class="mb-6">
            <a href="{{ route('payments.show', $payment) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-emerald-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke Detail Pembayaran
            </a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Edit Pembayaran</h1>
            <p class="mt-1.5 text-sm text-slate-500">Perbarui data pembayaran {{ $payment->payment_no }} dan alokasinya. Perubahan alokasi akan menghitung ulang status Invoice/PI terkait.</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @include('payments._form', [
                'payment' => $payment,
                'customers' => $customers,
                'targets' => $targets,
            ])
        </div>
    </div>
@endsection
