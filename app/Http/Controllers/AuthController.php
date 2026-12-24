<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()?->isAdmin()
                ? redirect()->route('dashboard')
                : redirect()->route('pos.index');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
        ]);

        $loginInput = trim($validated['login']);

        $user = User::where('username', $loginInput)
            ->orWhere('email', $loginInput)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return back()
                ->withInput($request->only('login'))
                ->with('error', 'Usuario o contraseña incorrectos.');
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('login'))
                ->with('error', 'Esta cuenta de usuario está desactivada.');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $defaultRedirect = $user->isAdmin() ? route('dashboard') : route('pos.index');

        $response = redirect()->intended($defaultRedirect)
            ->with('success', "Bienvenido(a), {$user->name}.");

        if ($user->isAdmin()) {
            $birthdayAlerts = Customer::buildBirthdayAlertsPayload(3);
            if ($birthdayAlerts !== null) {
                $response->with('birthday_alerts', $birthdayAlerts);
            }
        }

        return $response;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Sesión cerrada correctamente.');
    }
}
