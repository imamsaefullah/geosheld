<?php

namespace App\Http\Controllers;

use App\Models\Feature;
use App\Models\User;
use App\Services\FeatureAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeatureController extends Controller
{
    public function __construct(private readonly FeatureAccess $features) {}

    /**
     * Checklist fitur per pengguna admin.
     */
    public function index(Request $request): View
    {
        $adminUsers = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->with('features')
            ->withCount('features')
            ->orderBy('name')
            ->get();

        $selectedUser = $adminUsers->firstWhere('id', (int) $request->query('user'))
            ?? $adminUsers->first();

        $features = Feature::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->groupBy('group');

        $selectedCodes = $selectedUser
            ? $selectedUser->features->pluck('code')->all()
            : [];

        return view('features.index', [
            'adminUsers' => $adminUsers,
            'features' => $features,
            'selectedUser' => $selectedUser,
            'selectedCodes' => $selectedCodes,
        ]);
    }

    /**
     * Simpan checklist fitur untuk satu pengguna admin.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in(Feature::query()->pluck('code')->all())],
        ], [
            'user_id.required' => 'Pilih pengguna admin yang akan diatur hak aksesnya.',
            'user_id.exists' => 'Pengguna tidak ditemukan.',
            'features.array' => 'Format checklist fitur tidak valid.',
            'features.*.in' => 'Ada fitur yang tidak dikenali.',
        ]);

        $user = User::query()->findOrFail($validated['user_id']);

        if (! $user->isAdmin()) {
            throw ValidationException::withMessages([
                'user_id' => 'Checklist fitur hanya dapat diatur untuk pengguna dengan role admin. Superadmin selalu memiliki akses penuh.',
            ]);
        }

        $this->features->syncForUser($user, $validated['features'] ?? []);
        $this->features->flush();

        return redirect()
            ->route('features.index', ['user' => $user->id])
            ->with('success', "Checklist fitur untuk {$user->name} berhasil diperbarui.");
    }
}
