<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\Feature;
use App\Models\User;
use App\Services\FeatureAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly FeatureAccess $features) {}

    /**
     * Daftar pengguna aplikasi.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount('features')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("case when role = 'superadmin' then 0 else 1 end")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $superAdminCount = User::query()
            ->where('role', User::ROLE_SUPERADMIN)
            ->count();

        return view('users.index', compact('users', 'search', 'superAdminCount'));
    }

    /**
     * Form tambah pengguna.
     */
    public function create(): View
    {
        return view('users.create', [
            'features' => $this->featureGroups(),
        ]);
    }

    /**
     * Simpan pengguna baru.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $featureCodes = $data['features'] ?? [];
        unset($data['features']);

        $user = User::query()->create($data);

        if ($user->isAdmin()) {
            $this->features->syncForUser($user, $featureCodes);
            $this->features->flush();
        }

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$user->name} berhasil ditambahkan sebagai {$user->roleLabel()}.");
    }

    /**
     * Form edit pengguna.
     */
    public function edit(User $user): View
    {
        $user->load('features');

        return view('users.edit', [
            'user' => $user,
            'features' => $this->featureGroups(),
        ]);
    }

    /**
     * Perbarui data pengguna dan checklist fitur admin.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $featureCodes = $data['features'] ?? [];
        unset($data['features']);

        if ($user->is($request->user()) && $data['role'] !== User::ROLE_SUPERADMIN) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menurunkan role akun sendiri. Minta superadmin lain untuk melakukannya.',
            ]);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        if ($user->isAdmin()) {
            $this->features->syncForUser($user, $featureCodes);
        }

        $this->features->flush();

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Hapus pengguna. Superadmin terakhir dan akun sendiri tidak dapat dihapus.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->isSuperAdmin() && User::query()->where('role', User::ROLE_SUPERADMIN)->count() <= 1) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Superadmin terakhir tidak dapat dihapus. Jadikan pengguna lain superadmin terlebih dahulu.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', "Pengguna {$name} berhasil dihapus.");
    }

    /**
     * Daftar fitur terdaftar, dikelompokkan untuk checklist di form pengguna.
     */
    private function featureGroups()
    {
        return Feature::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->groupBy('group');
    }
}
