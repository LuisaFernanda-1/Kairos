<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Gestión de usuarios (solo administradores). Los usuarios no se eliminan porque
 * sus facturas, compras y la auditoría los referencian: se desactivan.
 */
class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = User::orderBy('name')->get();

        return view('usuarios.index', compact('usuarios'));
    }

    public function create()
    {
        return view('usuarios.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => 'required|string|min:8|confirmed',
        ]);

        $usuario = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
        $usuario->rol = $validated['rol'];
        // La contraseña la eligió el administrador: el usuario debe cambiarla al entrar.
        $usuario->debe_cambiar_password = true;
        $usuario->save();

        return redirect()->route('usuarios.index')
            ->with('successMsg', "Usuario {$usuario->name} creado correctamente.");
    }

    public function edit(User $usuario)
    {
        return view('usuarios.edit', compact('usuario'));
    }

    public function update(Request $request, User $usuario)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if ($validated['rol'] !== $usuario->rol) {
            if ($error = $this->motivoParaNoRestringir($usuario)) {
                return back()->withInput()->withErrors(['rol' => $error]);
            }
        }

        $usuario->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);
        $usuario->rol = $validated['rol'];

        if (! empty($validated['password'])) {
            $usuario->password = $validated['password'];
            // Si el administrador le asigna una contraseña a otra persona, esa persona la cambia al entrar.
            $usuario->debe_cambiar_password = ! $usuario->is($request->user());
        }

        $usuario->save();

        return redirect()->route('usuarios.index')
            ->with('successMsg', "Usuario {$usuario->name} actualizado correctamente.");
    }

    public function cambioestadousuario(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:users,id',
            'estado' => 'required|boolean',
        ]);

        $usuario = User::findOrFail($validated['id']);

        if (! $validated['estado'] && ($error = $this->motivoParaNoRestringir($usuario))) {
            return response()->json(['success' => false, 'message' => $error]);
        }

        $usuario->activo = (bool) $validated['estado'];
        $usuario->save();

        return response()->json(['success' => true, 'message' => 'Estado actualizado correctamente.']);
    }

    /**
     * Devuelve por qué no se le puede quitar el rol o desactivar a un usuario, o null si se puede.
     */
    private function motivoParaNoRestringir(User $usuario): ?string
    {
        if ($usuario->is(Auth::user())) {
            return 'No puede quitarse el rol de administrador ni desactivar su propia cuenta. Pídaselo a otro administrador.';
        }

        if ($usuario->esUltimoAdminActivo()) {
            return 'Este es el único administrador activo. Asigne primero otro administrador.';
        }

        return null;
    }
}
