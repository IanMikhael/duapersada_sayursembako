<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('roles')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN username = 'IT.DuaPersada' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'roles' => Role::where('name', '!=', 'Super Admin')->orderBy('name')->pluck('name'),
            'roleList' => Role::where('name', '!=', 'Super Admin')->withCount('users')->orderBy('name')->get(['id', 'name']),
            'pageOptions' => User::PAGE_OPTIONS,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['username' => trim($request->username)]);
        $validPageKeys = array_column(User::PAGE_OPTIONS, 'key');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+$/', 'max:50', 'unique:users,username'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', 'string', Rule::in(Role::where('name', '!=', 'Super Admin')->pluck('name')->all())],
            'is_active' => ['boolean'],
            'allowed_pages' => ['nullable', 'array'],
            'allowed_pages.*' => ['string', Rule::in($validPageKeys)],
        ]);

        $allowedPages = $validated['role'] === 'Pembeli'
            ? ['dashboard', 'sales.index']
            : array_values(array_unique($validated['allowed_pages'] ?? []));

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
            'allowed_pages' => $allowedPages,
        ]);

        $user->assignRole($validated['role']);

        activity('Role')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties(['attributes' => ['role' => $validated['role'], 'allowed_pages' => $allowedPages]])
            ->log('created');

        return back()->with('success', 'User berhasil ditambahkan.');
    }

    public function update(Request $request, User $user)
    {
        $request->merge(['username' => trim($request->username)]);
        $validPageKeys = array_column(User::PAGE_OPTIONS, 'key');
        $isTargetSuperAdmin = $user->isSuperAdmin();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+$/', 'max:50', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'is_active' => ['required', 'boolean'],
            'allowed_pages' => ['nullable', 'array'],
            'allowed_pages.*' => ['string', Rule::in($validPageKeys)],
        ];

        if (!$isTargetSuperAdmin) {
            $rules['role'] = ['required', 'string', Rule::in(Role::where('name', '!=', 'Super Admin')->pluck('name')->all())];
        }

        $validated = $request->validate($rules);

        if ($user->id === $request->user()->id && !$validated['is_active']) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Super Admin Anda sendiri.');
        }

        $data = [
            'name' => $validated['name'],
            'is_active' => $isTargetSuperAdmin ? true : $validated['is_active'],
        ];

        if (!$isTargetSuperAdmin) {
            $data['username'] = $validated['username'];
            $data['allowed_pages'] = $validated['role'] === 'Pembeli'
                ? ['dashboard', 'sales.index']
                : array_values(array_unique($validated['allowed_pages'] ?? []));
        }

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $oldRole = $user->roles->first()?->name;
        $user->update($data);

        if (!$isTargetSuperAdmin) {
            $user->syncRoles([$validated['role']]);
            if ($oldRole !== $validated['role']) {
                activity('Role')
                    ->causedBy($request->user())
                    ->performedOn($user)
                    ->withProperties([
                        'old' => ['role' => $oldRole],
                        'attributes' => ['role' => $validated['role']],
                    ])
                    ->log('updated');
            }
        }

        return back()->with('success', 'Data user dan hak akses berhasil diperbarui.');
    }

    public function storeRole(Request $request)
    {
        $request->merge(['name' => trim((string) $request->name)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')],
        ], [
            'name.required' => 'Nama role wajib diisi.',
            'name.unique' => 'Role tersebut sudah ada.',
        ]);

        Role::create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        return back()->with('success', 'Role "' . $validated['name'] . '" berhasil ditambahkan.');
    }

    public function destroyRole(Role $role)
    {
        if (in_array($role->name, ['Super Admin', 'Pembeli'], true)) {
            return back()->with('error', 'Role sistem "' . $role->name . '" tidak dapat dihapus.');
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', 'Role "' . $role->name . '" masih digunakan oleh user. Pindahkan role user tersebut terlebih dahulu.');
        }

        $roleName = $role->name;
        $role->delete();

        return back()->with('success', 'Role "' . $roleName . '" berhasil dihapus.');
    }
}
