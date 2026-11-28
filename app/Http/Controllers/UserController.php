<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = trim((string) $request->query('search', ''));
        $roleFilter = (string) $request->query('role', '');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('nip_nrp', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, Role::values(), true), fn ($q) => $q->where('role', $roleFilter))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
            'roleFilter' => $roleFilter,
            'roles' => Role::cases(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.create', [
            'roles' => Role::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request): void {
            $user = User::query()->create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'nip_nrp' => $data['nip_nrp'] ?? null,
                'role' => $data['role'],
                'password' => $data['password'],
                'is_active' => (bool) $data['is_active'],
            ]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'CREATE_USER',
                'target_type' => User::class,
                'target_id' => $user->id,
                'old_values' => null,
                'new_values' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'nip_nrp' => $user->nip_nrp,
                    'role' => $user->role->value,
                    'is_active' => $user->is_active,
                ],
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.edit', [
            'user' => $user,
            'roles' => Role::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $user, $request): void {
            $oldValues = [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'nip_nrp' => $user->nip_nrp,
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ];

            $payload = [
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'nip_nrp' => $data['nip_nrp'] ?? null,
                'role' => $data['role'],
                'is_active' => (bool) $data['is_active'],
            ];

            if (! empty($data['password'])) {
                $payload['password'] = $data['password'];
            }

            $user->update($payload);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => 'UPDATE_USER',
                'target_type' => User::class,
                'target_id' => $user->id,
                'old_values' => $oldValues,
                'new_values' => [
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'nip_nrp' => $user->nip_nrp,
                    'role' => $user->role->value,
                    'is_active' => $user->is_active,
                ],
                'created_at' => now(),
            ]);
        });

        return redirect()
            ->route('users.index')
            ->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return back()->with('error', 'Admin tidak dapat menonaktifkan akun miliknya sendiri.');
        }

        Gate::authorize('toggleStatus', $user);

        DB::transaction(function () use ($request, $user): void {
            $oldStatus = $user->is_active;
            $newStatus = ! $oldStatus;

            $user->update(['is_active' => $newStatus]);

            AuditLog::query()->create([
                'user_id' => $request->user()->id,
                'action' => $newStatus ? 'ACTIVATE_USER' : 'DEACTIVATE_USER',
                'target_type' => User::class,
                'target_id' => $user->id,
                'old_values' => ['is_active' => $oldStatus],
                'new_values' => ['is_active' => $newStatus],
                'created_at' => now(),
            ]);
        });

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('users.index')
            ->with('success', "Akun {$user->name} berhasil {$statusLabel}.");
    }
}
