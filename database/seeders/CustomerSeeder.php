<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Seed master customer / PT contoh.
     */
    public function run(): void
    {
        $customers = [
            ['name' => 'PT Nusantara Foods', 'npwp' => '01.234.567.8-901.000', 'address' => 'Jl. Industri Raya No. 12, Kawasan Industri Jababeka, Cikarang, Bekasi'],
            ['name' => 'PT Arunika Coffee', 'npwp' => '02.345.678.9-902.000', 'address' => 'Jl. Raya Bandung No. 45, Bandung, Jawa Barat'],
            ['name' => 'PT Meridian Skincare', 'npwp' => '03.456.789.0-903.000', 'address' => 'Jl. Sudirman Kav. 21, Jakarta Selatan'],
            ['name' => 'PT Karya Prima', 'npwp' => '04.567.890.1-904.000', 'address' => 'Jl. Ahmad Yani No. 88, Surabaya, Jawa Timur'],
        ];

        foreach ($customers as $data) {
            Customer::withTrashed()->firstOrCreate(
                ['npwp' => $data['npwp']],
                $data,
            );
        }
    }
}
