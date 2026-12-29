<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Hitung ulang pajak invoice lama sesuai ketentuan DPP PPN:
     * DPP = subtotal x 11/12, PPN = DPP x tarif PPN, total = subtotal + PPN.
     */
    public function up(): void
    {
        DB::table('invoices')
            ->orderBy('id')
            ->chunkById(100, function ($invoices): void {
                foreach ($invoices as $invoice) {
                    $subtotal = round((float) $invoice->subtotal, 2);
                    $rate = (float) $invoice->ppn_rate;
                    $dpp = round($subtotal * 11 / 12, 2);
                    $ppn = round($dpp * $rate / 100, 2);
                    $total = round($subtotal + $ppn, 2);

                    DB::table('invoices')->where('id', $invoice->id)->update([
                        'dpp_amount' => $dpp,
                        'ppn_amount' => $ppn,
                        'total_amount' => $total,
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Perhitungan pajak lama tidak dikembalikan otomatis.
    }
};
