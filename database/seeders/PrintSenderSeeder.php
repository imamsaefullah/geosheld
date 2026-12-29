<?php

namespace Database\Seeders;

use App\Models\PrintSender;
use Illuminate\Database\Seeder;

class PrintSenderSeeder extends Seeder
{
    /**
     * Buat data pengirim awal bila belum ada.
     */
    public function run(): void
    {
        if (PrintSender::query()->exists()) {
            return;
        }

        PrintSender::query()->create([
            'company_name' => 'PT. SANCHUAN PACKING INDONESIA',
            'address' => 'JL. LANUD GORDA KP. MALANG NENGAH RT 001 RW 001 KIBIN, KAB SERANG, BANTEN',
            'attention' => 'UP IMAM SAEFULLA',
            'sort_order' => 1,
        ]);
    }
}
