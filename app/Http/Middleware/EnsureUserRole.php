<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Verifica que el usuario autenticado esté activo y tenga uno de los roles permitidos.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Tu usuario se encuentra desactivado. Contacta al administrador.');
        }

        // El rol admin siempre tiene acceso total
        if ($user->role === 'admin' || in_array($user->role, $roles, true)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para ejecutar esta acción.',
            ], 403);
        }

        return redirect()->route('pos.index')
            ->with('error', 'Acceso restringido: tu perfil de Ventas solo está autorizado para Terminal POS y Abonos de Cartera.');
    }
}
