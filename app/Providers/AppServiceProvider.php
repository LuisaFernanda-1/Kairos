<?php

namespace App\Providers;

use App\Models\Auditoria;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // La interfaz es Bootstrap 4 (AdminLTE): los enlaces de página usan su marcado.
        Paginator::useBootstrapFour();

        // Auditoría de sesiones.
        Event::listen(Login::class, fn (Login $e) => Auditoria::registrar('login', usuario: $e->user));

        Event::listen(Logout::class, function (Logout $e) {
            if ($e->user) {
                Auditoria::registrar('logout', usuario: $e->user);
            }
        });

        // Solo se guarda el correo intentado, nunca la contraseña. No se asocia a un
        // usuario porque quien lo intentó no está autenticado.
        Event::listen(Failed::class, fn (Failed $e) => Auditoria::registrar('login_fallido', nuevos: [
            'email' => $e->credentials['email'] ?? null,
            'cuenta_existe' => $e->user !== null,
        ]));
    }
}
