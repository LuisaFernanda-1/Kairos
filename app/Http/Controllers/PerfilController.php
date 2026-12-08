<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarPasswordRequest;
use Illuminate\Http\Request;

/** Cambio de contraseña del propio usuario (obligatorio en el primer ingreso). */
class PerfilController extends Controller
{
    public function password(Request $request)
    {
        return view('perfil.password', ['obligatorio' => $request->user()->debe_cambiar_password]);
    }

    public function actualizarPassword(CambiarPasswordRequest $request)
    {
        $user = $request->user();
        $user->password = $request->validated('password');
        $user->debe_cambiar_password = false;
        $user->save();

        // Nuevo identificador de sesión tras cambiar la credencial.
        $request->session()->regenerate();

        return redirect()->route('home')->with('successMsg', 'Contraseña actualizada correctamente.');
    }
}
