@extends('layouts.app')

@section('title', 'Buat Proforma Invoice (PI)')

@section('content')
    <div class="mx-auto max-w-5xl">
        <div class="mb-6">
            <a href="{{ route('invoices.index', ['tab' => 'pi']) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 transition hover:text-violet-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M19 12H5M11 18l-6-6 6-6" />
                </svg>
                Kembali ke PI
            </a>
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Buat Proforma Invoice (PI)</h1>
            <p class="mt-1.5 text-sm text-slate-500">Isi transaksi penuh dan persentase DP. Setelah PI disimpan, Anda dapat mencetaknya dan menerbitkan Invoice DP/Pelunasan serta Faktur Pajak.</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @include('proforma-invoices._form', ['customers' => $customers, 'nextPiNo' => $nextPiNo, 'purchaseOrder' => $purchaseOrder ?? null])
        </div>
    </div>
@endsection
