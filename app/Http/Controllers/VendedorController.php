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
    public function index()
    {
        $vendedores = Vendedor::all();
        return view('vendedores.index', compact('vendedores'));
    }

    public function create()
    {
        return view('vendedores.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'             => 'required|string|max:255',
            'telefono'           => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'estado'             => 'required|boolean',
        ]);

        Vendedor::create([
            'nombre'             => $request->nombre,
            'telefono'           => $request->telefono,
            'correo_electronico' => $request->correo_electronico,
            'estado'             => $request->estado,
            'fecha_registro'     => now(),
            'registrado_por'     => Auth::id(),
        ]);

        return redirect()->route('vendedores.index')->with('success', 'Vendedor creado exitosamente.');
    }

    public function show(Vendedor $vendedor)
    {
        return view('vendedores.show', compact('vendedor'));
    }

    public function edit(Vendedor $vendedor)
    {
        return view('vendedores.edit', compact('vendedor'));
    }

    public function update(Request $request, Vendedor $vendedor)
    {
        $request->validate([
            'nombre'             => 'required|string|max:255',
            'telefono'           => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'estado'             => 'required|boolean',
        ]);

        $vendedor->update([
            'nombre'             => $request->nombre,
            'telefono'           => $request->telefono,
            'correo_electronico' => $request->correo_electronico,
            'estado'             => $request->estado,
        ]);

        return redirect()->route('vendedores.index')->with('success', 'Vendedor actualizado correctamente.');
    }

    public function destroy(Vendedor $vendedor)
    {
        // Verificar si el vendedor tiene facturas antes de eliminar
        if ($vendedor->facturas()->exists()) {
            return redirect()->route('vendedores.index')
                ->with('error', 'No se puede eliminar a "' . $vendedor->nombre . '" porque tiene facturas registradas. Desactívalo en su lugar.');
        }

        try {
            $vendedor->delete();
            return redirect()->route('vendedores.index')->with('success', 'Vendedor eliminado exitosamente.');
        } catch (QueryException $e) {
            Log::error('Error al eliminar vendedor ID ' . $vendedor->id . ': ' . $e->getMessage());
            return redirect()->route('vendedores.index')
                ->with('error', 'No se puede eliminar este vendedor porque tiene información relacionada.');
        }
    }

    public function cambioestadovendedor(Request $request)
    {
        $vendedor = Vendedor::find($request->id);
        $vendedor->estado = $request->estado;
        $vendedor->save();
    }
}
