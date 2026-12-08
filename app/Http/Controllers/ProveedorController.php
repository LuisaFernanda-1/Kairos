<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ProveedorController extends Controller
{
    public function index()
    {
        $proveedores = Proveedor::all();

        return view('proveedores.index', compact('proveedores'));
    }

    public function show(Proveedor $proveedor)
    {
        return view('proveedores.show', compact('proveedor'));
    }

    public function create()
    {
        return view('proveedores.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'tipo_persona' => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit' => 'nullable|string|max:20|unique:proveedores,nit',
            'telefono' => 'nullable|string|max:15',
            'correo_electronico' => 'nullable|email',
            'direccion' => 'nullable|string|max:255',
            'municipio' => 'nullable|string|max:100',
            'plazo_credito_dias' => 'required|integer|min:0|max:365',
            'estado' => 'required|boolean',
        ]);

        $validated['registrado_por'] = Auth::id();
        Proveedor::create($validated);

        return redirect()->route('proveedores.index')->with('success', 'Proveedor registrado correctamente.');
    }

    public function edit(Proveedor $proveedor)
    {
        return view('proveedores.edit', compact('proveedor'));
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'tipo_persona' => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit' => 'nullable|string|max:20|unique:proveedores,nit,'.$proveedor->id,
            'telefono' => 'nullable|string|max:15',
            'correo_electronico' => 'nullable|email',
            'direccion' => 'nullable|string|max:255',
            'municipio' => 'nullable|string|max:100',
            'plazo_credito_dias' => 'required|integer|min:0|max:365',
            'estado' => 'required|boolean',
        ]);

        $proveedor->update($validated);

        return redirect()->route('proveedores.index')->with('success', 'Proveedor actualizado correctamente.');
    }

    public function destroy(Proveedor $proveedor)
    {
        try {
            $proveedor->delete();

            return redirect()->route('proveedores.index')->with('success', 'Proveedor eliminado exitosamente.');
        } catch (QueryException $e) {
            Log::error('Error al eliminar proveedor: '.$e->getMessage());

            return redirect()->route('proveedores.index')->with('error', 'El proveedor tiene información relacionada y no puede ser eliminado.');
        } catch (Exception $e) {
            Log::error('Error inesperado al eliminar proveedor: '.$e->getMessage());

            return redirect()->route('proveedores.index')->with('error', 'Error inesperado al eliminar el proveedor.');
        }
    }

    public function cambioestadoproveedor(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:proveedores,id',
            'estado' => 'required|boolean',
        ]);

        $proveedor = Proveedor::findOrFail($validated['id']);
        $proveedor->estado = $validated['estado'];
        $proveedor->save();

        return response()->json(['success' => true, 'message' => 'Estado actualizado correctamente.']);
    }
}
