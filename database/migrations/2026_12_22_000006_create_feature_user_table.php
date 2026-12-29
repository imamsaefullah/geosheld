<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hak akses fitur kini diatur per pengguna admin, bukan global untuk semua admin.
     */
    public function up(): void
    {
        Schema::create('feature_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'feature_id']);
        });

        // Salin checklist global yang berlaku saat ini ke setiap pengguna admin
        // agar akses yang sudah berjalan tidak hilang setelah migrasi.
        $enabledFeatureIds = DB::table('features')
            ->where('admin_enabled', true)
            ->pluck('id');

        if ($enabledFeatureIds->isNotEmpty()) {
            $now = now();
            $adminIds = DB::table('users')
                ->where('role', 'admin')
                ->pluck('id');

            $rows = [];

            foreach ($adminIds as $userId) {
                foreach ($enabledFeatureIds as $featureId) {
                    $rows[] = [
                        'user_id' => $userId,
                        'feature_id' => $featureId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('feature_user')->insert($chunk);
            }
        }

        Schema::table('features', function (Blueprint $table) {
            $table->dropColumn('admin_enabled');
        });
    }

    /**
     * Kembalikan checklist ke pengaturan global berdasarkan fitur yang paling banyak dimiliki admin.
     */
    public function down(): void
    {
        Schema::table('features', function (Blueprint $table) {
            $table->boolean('admin_enabled')->default(true);
        });

        Schema::dropIfExists('feature_user');
    }
};
