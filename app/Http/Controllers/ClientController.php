<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::with('user')
            ->withCount('sales')
            ->when($request->search, function ($q, $s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%");
            })
            ->latest()
            ->paginate($request->input('per_page') === 'all' ? 100000 : (in_array((int) $request->input('per_page', 10), [10, 25, 50, 100], true) ? (int) $request->input('per_page', 10) : 10))
            ->withQueryString();

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        if ($request->filled('username')) {
            $request->merge(['username' => Str::lower(trim($request->username))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'create_account' => ['boolean'],
            'username' => ['required_if:create_account,true', 'nullable', 'string', 'alpha_dash', 'max:50', 'unique:users,username'],
            'password' => ['required_if:create_account,true', 'nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($validated) {
            $userId = null;

            if (!empty($validated['create_account'])) {
                $user = User::create([
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'password' => Hash::make($validated['password']),
                    'is_active' => true,
                ]);
                $user->assignRole('Pembeli');
                $userId = $user->id;
            }

            Client::create([
                'user_id' => $userId,
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'is_active' => true,
            ]);
        });

        return back()->with('success', 'Client baru berhasil disimpan.');
    }

    public function update(Request $request, Client $client)
    {
        if ($request->filled('username')) {
            $request->merge(['username' => Str::lower(trim($request->username))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
            'create_account' => ['boolean'],
            'username' => [
                'nullable',
                'string',
                'alpha_dash',
                'max:50',
                Rule::unique('users', 'username')->ignore($client->user_id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($validated, $client) {
            $userId = $client->user_id;

            if ($userId && $client->user) {
                $userData = [
                    'name' => $validated['name'],
                    'is_active' => $validated['is_active'],
                ];
                if (!empty($validated['username'])) {
                    $userData['username'] = $validated['username'];
                }
                if (!empty($validated['password'])) {
                    $userData['password'] = Hash::make($validated['password']);
                }
                $client->user->update($userData);
            } elseif (!empty($validated['create_account']) && !empty($validated['username'])) {
                $user = User::create([
                    'name' => $validated['name'],
                    'username' => $validated['username'],
                    'password' => Hash::make($validated['password'] ?? '123456'),
                    'is_active' => $validated['is_active'],
                ]);
                $user->assignRole('Pembeli');
                $userId = $user->id;
            }

            $client->update([
                'user_id' => $userId,
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'is_active' => $validated['is_active'],
            ]);
        });

        return back()->with('success', 'Data client berhasil diperbarui.');
    }
}
