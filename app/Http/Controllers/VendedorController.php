<?php

namespace App\Http\Controllers;

use App\Models\Vendedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;
use Exception;

class VendedorController extends Controller
{
    // Mostrar todos los vendedores
    public function index()
    {
        $vendedores = Vendedor::all();
        return view('vendedores.index', compact('vendedores'));
    }

    // Mostrar el formulario para crear un nuevo vendedor
    public function create()
    {
        return view('vendedores.create');
    }

    // Guardar un nuevo vendedor en la base de datos
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'estado' => 'required|boolean',
        ]);

        Vendedor::create([
            'nombre' => $request->nombre,
            'telefono' => $request->telefono,
            'correo_electronico' => $request->correo_electronico,
            'estado' => $request->estado,
            'fecha_registro' => now(),
            'registrado_por' => Auth::id()
        ]);

        return redirect()->route('vendedores.index')->with('success', 'Vendedor creado exitosamente.');
    }

    // Mostrar los detalles de un vendedor
    public function show(Vendedor $vendedor)
    {
        return view('vendedores.show', compact('vendedor'));
    }

    // Mostrar el formulario de edición
    public function edit(Vendedor $vendedor)
    {
        return view('vendedores.edit', compact('vendedor'));
    }

    // Actualizar un vendedor
    public function update(Request $request, Vendedor $vendedor)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'estado' => 'required|boolean',
        ]);

        $vendedor->update([
            'nombre' => $request->nombre,
            'telefono' => $request->telefono,
            'correo_electronico' => $request->correo_electronico,
            'estado' => $request->estado,
        ]);

        return redirect()->route('vendedores.index')->with('success', 'Vendedor actualizado correctamente.');
    }

    // Eliminar un vendedor
    public function destroy(Vendedor $vendedor)
    {
        try {
            $vendedor->delete();
            return redirect()->route('vendedores.index')->with('success', 'Vendedor eliminado exitosamente.');
        } catch (QueryException $e) {
            Log::error('Error al eliminar vendedor: ' . $e->getMessage());
            return redirect()->route('vendedores.index')->withErrors('El vendedor tiene información relacionada. No puede ser eliminado.');
        } catch (Exception $e) {
            Log::error('Error inesperado al eliminar vendedor: ' . $e->getMessage());
            return redirect()->route('vendedores.index')->withErrors('Ocurrió un error inesperado al eliminar el vendedor.');
        }
    }

    public function cambioestadovendedor(Request $request)
    {
        $vendedor = Vendedor::find($request->id);
        $vendedor->estado = $request->estado;
        $vendedor   ->save();
    }

}
