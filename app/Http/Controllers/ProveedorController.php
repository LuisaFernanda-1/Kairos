<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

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
            'nombre'             => 'required|string|max:255',
            'tipo_persona'       => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit'                => 'nullable|string|max:20|unique:proveedores,nit',
            'telefono'           => 'nullable|string|max:15',
            'correo_electronico' => 'nullable|email',
            'direccion'          => 'nullable|string|max:255',
            'municipio'          => 'nullable|string|max:100',
            'estado'             => 'required|boolean',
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
            'nombre'             => 'required|string|max:255',
            'tipo_persona'       => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit'                => 'nullable|string|max:20|unique:proveedores,nit,' . $proveedor->id,
            'telefono'           => 'nullable|string|max:15',
            'correo_electronico' => 'nullable|email',
            'direccion'          => 'nullable|string|max:255',
            'municipio'          => 'nullable|string|max:100',
            'estado'             => 'required|boolean',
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
            Log::error('Error al eliminar proveedor: ' . $e->getMessage());
            return redirect()->route('proveedores.index')->with('error', 'El proveedor tiene información relacionada y no puede ser eliminado.');
        } catch (Exception $e) {
            Log::error('Error inesperado al eliminar proveedor: ' . $e->getMessage());
            return redirect()->route('proveedores.index')->with('error', 'Error inesperado al eliminar el proveedor.');
        }
    }

    public function cambioestadoproveedor(Request $request)
    {
        $proveedor = Proveedor::find($request->id);
        $proveedor->estado = $request->estado;
        $proveedor->save();
    }
}
