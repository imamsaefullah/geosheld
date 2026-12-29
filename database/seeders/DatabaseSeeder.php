<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@sanchuan.co.id'],
            [
                'name' => 'Admin Sanchuan',
                'password' => Hash::make('sanchuan123'),
                'role' => User::ROLE_SUPERADMIN,
            ],
        );

        $this->call([
            FeatureSeeder::class,
            CustomerSeeder::class,
            StockSeeder::class,
            PrintAddressSeeder::class,
            PrintSenderSeeder::class,
        ]);
    }
}
