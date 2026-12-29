<?php

namespace Database\Seeders;

use App\Models\Feature;
use Illuminate\Database\Seeder;

class FeatureSeeder extends Seeder
{
    /**
     * Seed daftar fitur yang dapat diatur untuk role admin.
     */
    public function run(): void
    {
        $features = [
            [
                'code' => 'items.view',
                'name' => 'Melihat master barang',
                'description' => 'Melihat daftar barang, stok saat ini, dan status stok menipis.',
                'group' => 'Master Barang',
                'sort_order' => 10,
            ],
            [
                'code' => 'items.manage',
                'name' => 'Mengelola master barang',
                'description' => 'Menambah barang baru, mengubah data barang, dan menghapus barang.',
                'group' => 'Master Barang',
                'sort_order' => 20,
            ],
            [
                'code' => 'customers.view',
                'name' => 'Melihat master customer',
                'description' => 'Melihat daftar PT customer beserta NPWP dan alamat.',
                'group' => 'Master Customer',
                'sort_order' => 30,
            ],
            [
                'code' => 'customers.manage',
                'name' => 'Mengelola master customer',
                'description' => 'Menambah, mengubah, dan menghapus data customer.',
                'group' => 'Master Customer',
                'sort_order' => 40,
            ],
            [
                'code' => 'productions.view',
                'name' => 'Melihat produksi harian',
                'description' => 'Melihat jumlah produksi hari ini dan riwayat produksi.',
                'group' => 'Produksi',
                'sort_order' => 50,
            ],
            [
                'code' => 'productions.create',
                'name' => 'Mencatat produksi harian',
                'description' => 'Mencatat barang yang diproduksi sehingga stok bertambah dan masuk riwayat mutasi.',
                'group' => 'Produksi',
                'sort_order' => 60,
            ],
            [
                'code' => 'movements.view',
                'name' => 'Melihat riwayat mutasi',
                'description' => 'Melihat kartu stok dan memfilter transaksi masuk/keluar.',
                'group' => 'Mutasi Stok',
                'sort_order' => 70,
            ],
            [
                'code' => 'movements.create',
                'name' => 'Mencatat barang masuk & keluar',
                'description' => 'Mencatat mutasi stok baru melalui form cepat.',
                'group' => 'Mutasi Stok',
                'sort_order' => 80,
            ],
            [
                'code' => 'invoices.view',
                'name' => 'Melihat invoice',
                'description' => 'Melihat daftar invoice dan membuka tampilan cetak invoice.',
                'group' => 'Invoice',
                'sort_order' => 90,
            ],
            [
                'code' => 'invoices.manage',
                'name' => 'Mengelola invoice',
                'description' => 'Membuat, mengubah, dan menghapus invoice penjualan.',
                'group' => 'Invoice',
                'sort_order' => 100,
            ],
            [
                'code' => 'payments.view',
                'name' => 'Melihat pembayaran & laporan',
                'description' => 'Melihat daftar pembayaran, laporan penerimaan bank, dan alokasi ke invoice/PI.',
                'group' => 'Pembayaran',
                'sort_order' => 110,
            ],
            [
                'code' => 'payments.manage',
                'name' => 'Mengelola pembayaran',
                'description' => 'Mencatat, mengubah, menghapus pembayaran, serta mengalokasikan ke invoice/PI.',
                'group' => 'Pembayaran',
                'sort_order' => 120,
            ],
        ];

        foreach ($features as $data) {
            $feature = Feature::query()->firstOrNew(['code' => $data['code']]);

            $feature->fill($data);
            $feature->save();
        }
    }
}
