<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::withCount(['sales', 'payments'])
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:80', 'alpha_dash', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:admin,ventas'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $username = Str::lower(trim($validated['username']));
        $email = ! empty($validated['email'])
            ? trim($validated['email'])
            : "{$username}@eliteretail.co";

        User::create([
            'name' => trim($validated['name']),
            'username' => $username,
            'email' => $email,
            'role' => $validated['role'],
            'is_active' => true,
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')
            ->with('success', "Usuario [{$username}] con rol [".strtoupper($validated['role']).'] creado correctamente.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:admin,ventas'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $username = Str::lower(trim($validated['username']));
        $email = ! empty($validated['email'])
            ? trim($validated['email'])
            : ($user->email ?: "{$username}@eliteretail.co");

        $payload = [
            'name' => trim($validated['name']),
            'username' => $username,
            'email' => $email,
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('users.index')
            ->with('success', "Usuario [{$user->username}] actualizado correctamente.");
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->id === $user->id) {
            return back()->with('error', 'No puedes desactivar tu propio usuario con sesión activa.');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $stateLabel = $user->is_active ? 'activado' : 'desactivado';

        return back()->with('success', "Usuario [{$user->username}] {$stateLabel}.");
    }
}
