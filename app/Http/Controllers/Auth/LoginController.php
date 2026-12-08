<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    /** Se marca cuando la contraseña es correcta pero la cuenta está desactivada. */
    protected bool $cuentaInactiva = false;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /**
     * Solo permite iniciar sesión a cuentas activas. El callback se evalúa después de
     * validar la contraseña, así que no revela a terceros si una cuenta existe.
     */
    protected function attemptLogin(Request $request)
    {
        return $this->guard()->attemptWhen(
            $this->credentials($request),
            function (User $user) {
                $this->cuentaInactiva = ! $user->activo;

                return $user->activo;
            },
            $request->boolean('remember')
        );
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        throw ValidationException::withMessages([
            $this->username() => [$this->cuentaInactiva
                ? 'Tu cuenta está desactivada. Contacta a un administrador.'
                : trans('auth.failed')],
        ]);
    }
}
