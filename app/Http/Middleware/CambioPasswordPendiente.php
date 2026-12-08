<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mientras el usuario tenga pendiente el cambio de contraseña (primer ingreso o contraseña
 * asignada por un administrador) solo puede cambiarla o cerrar sesión.
 */
class CambioPasswordPendiente
{
    private const RUTAS_PERMITIDAS = ['perfil.password', 'perfil.password.actualizar', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->debe_cambiar_password && ! $request->routeIs(self::RUTAS_PERMITIDAS)) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Debe cambiar su contraseña antes de continuar.'], 403);
            }

            return redirect()->route('perfil.password')
                ->with('error', 'Por seguridad, debe cambiar su contraseña antes de continuar.');
        }

        return $next($request);
    }
}
