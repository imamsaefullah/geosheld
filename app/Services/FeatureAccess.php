<?php

namespace App\Services;

use App\Models\Feature;
use App\Models\User;
use Illuminate\Support\Collection;

class FeatureAccess
{
    /**
     * Fitur kelola/aksi yang otomatis membutuhkan fitur lihat sebagai prasyarat.
     *
     * @var array<string, string>
     */
    private const DEPENDENCIES = [
        'items.manage' => 'items.view',
        'customers.manage' => 'customers.view',
        'productions.create' => 'productions.view',
        'movements.create' => 'movements.view',
        'invoices.manage' => 'invoices.view',
        'payments.manage' => 'payments.view',
    ];

    /**
     * @var Collection<string, Feature>|null
     */
    private ?Collection $features = null;

    /**
     * Kode fitur yang dimiliki tiap pengguna pada request ini.
     *
     * @var array<int, Collection<int, string>>
     */
    private array $userFeatures = [];

    /**
     * Seluruh fitur yang terdaftar, diindeks berdasarkan kode.
     *
     * @return Collection<string, Feature>
     */
    public function all(): Collection
    {
        return $this->features ??= Feature::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->keyBy('code');
    }

    /**
     * Superadmin selalu memiliki seluruh akses. Admin hanya mendapatkan
     * fitur yang dicentang superadmin untuk akunnya sendiri.
     */
    public function allows(?User $user, string $code): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        if (! $this->all()->has($code)) {
            return false;
        }

        return $this->enabledCodes($user)->contains($code);
    }

    /**
     * Kode fitur yang diberikan kepada seorang pengguna admin.
     *
     * @return Collection<int, string>
     */
    public function enabledCodes(User $user): Collection
    {
        $key = (int) $user->getKey();

        return $this->userFeatures[$key] ??= $user->features()
            ->pluck('features.code')
            ->values();
    }

    /**
     * Rapikan pilihan fitur: buang kode tak dikenal, unik, dan lengkapi prasyarat.
     *
     * @param  array<int, string>  $codes
     * @return array<int, string>
     */
    public function normalize(array $codes): array
    {
        $known = $this->all();
        $enabled = collect($codes)
            ->map(fn ($code) => (string) $code)
            ->filter(fn (string $code) => $known->has($code))
            ->unique();

        foreach (self::DEPENDENCIES as $feature => $requirement) {
            if ($enabled->contains($feature)) {
                $enabled->push($requirement);
            }
        }

        return $enabled->unique()->values()->all();
    }

    /**
     * Simpan checklist fitur untuk satu pengguna admin.
     *
     * @param  array<int, string>  $codes
     */
    public function syncForUser(User $user, array $codes): void
    {
        $normalized = $this->normalize($codes);

        $featureIds = $this->all()
            ->filter(fn (Feature $feature) => in_array($feature->code, $normalized, true))
            ->pluck('id')
            ->all();

        $user->features()->sync($featureIds);

        unset($this->userFeatures[(int) $user->getKey()]);
    }

    /**
     * Hapus cache dalam request agar perubahan checklist langsung berlaku.
     */
    public function flush(): void
    {
        $this->features = null;
        $this->userFeatures = [];
    }
}
