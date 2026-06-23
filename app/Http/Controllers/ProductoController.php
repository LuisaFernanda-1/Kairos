<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Exception;

class ProductoController extends Controller
{
    public function create()
    {
        $productos = Producto::where('estado', '=', '1')->orderBy('nombre')->get();
        $proveedores = Proveedor::where('estado', '=', '1')->orderBy('nombre')->get();
        return view('productos.create', compact('productos', 'proveedores'));
    }

    public function index()
    {
        $productos = Producto::all();
        return view('productos.index', compact('productos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'precio_compra' => 'required|string',
            'precio_venta1' => 'required|string',
            'precio_venta2' => 'nullable|string',
            'precio_venta3' => 'nullable|string',
            'stockActual' => 'required|integer',
            'stockMinimo' => 'required|integer',
            'proveedor_id' => 'required|exists:proveedores,id',
            'estado' => 'required|boolean',
        ]);

        // Limpiar puntos de miles y convertir a número
        $validated['precio_compra'] = (float) str_replace(['.', ','], ['', '.'], $validated['precio_compra']);
        $validated['precio_venta1'] = (float) str_replace(['.', ','], ['', '.'], $validated['precio_venta1']);
        $validated['precio_venta2'] = $validated['precio_venta2'] ? (float) str_replace(['.', ','], ['', '.'], $validated['precio_venta2']) : null;
        $validated['precio_venta3'] = $validated['precio_venta3'] ? (float) str_replace(['.', ','], ['', '.'], $validated['precio_venta3']) : null;
        $validated['registrado_por'] = Auth::user()->id;

        Producto::create($validated);

        return redirect()->route('productos.index')->with('successMsg', 'El producto fue registrado exitosamente');
    }

    public function destroy(Producto $producto)
    {
        try {
            $producto->delete();
            return redirect()->route('productos.index')->with('successMsg', 'El producto fue eliminado exitosamente');
        } catch (QueryException $e) {
            Log::error('Error al eliminar producto: ' . $e->getMessage());
            return redirect()->route('productos.index')->withErrors('El producto tiene información relacionada. No puede ser eliminado.');
        } catch (Exception $e) {
            Log::error('Error inesperado al eliminar producto: ' . $e->getMessage());
            return redirect()->route('productos.index')->withErrors('Ocurrió un error inesperado al eliminar el producto.');
        }
    }

    public function cambioestadoproducto(Request $request)
    {
        $producto = Producto::find($request->id);
        $producto->estado = $request->estado;
        $producto->save();
    }

    public function show($id)
    {
        $producto = Producto::with(['proveedor', 'registradoPor'])->findOrFail($id);
        return view('productos.show', compact('producto'));
    }

    public function edit($id)
    {
        $producto = Producto::findOrFail($id);
        $proveedores = Proveedor::all();
        return view('productos.edit', compact('producto', 'proveedores'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'precio_venta1' => 'required|string',
            'precio_venta2' => 'nullable|string',
            'precio_venta3' => 'nullable|string',
            'stockMinimo' => 'required|integer|min:0',
            'proveedor_id' => 'required|exists:proveedores,id',
            'estado' => 'required|boolean',
        ]);

        // Limpiar puntos de miles y convertir a número
        $validated['precio_venta1'] = (float) str_replace(['.', ','], ['', '.'], $validated['precio_venta1']);
        $validated['precio_venta2'] = $validated['precio_venta2'] ? (float) str_replace(['.', ','], ['', '.'], $validated['precio_venta2']) : null;
        $validated['precio_venta3'] = $validated['precio_venta3'] ? (float) str_replace(['.', ','], ['', '.'], $validated['precio_venta3']) : null;

        $producto = Producto::findOrFail($id);
        $producto->update($validated);

        return redirect()->route('productos.index')->with('successMsg', 'El producto fue actualizado correctamente');
    }

    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'nombre'       => 'required|string|max:255',
            'precio_venta1'=> 'required|numeric|min:0',
            'precio_venta2'=> 'nullable|numeric|min:0',
            'precio_venta3'=> 'nullable|numeric|min:0',
            'stockMinimo'  => 'required|integer|min:0',
            'proveedor_id' => 'required|exists:proveedores,id',
        ]);

        $producto = Producto::create([
            'nombre'        => $validated['nombre'],
            'precio_compra' => 0,
            'precio_venta1' => $validated['precio_venta1'],
            'precio_venta2' => $validated['precio_venta2'] ?? null,
            'precio_venta3' => $validated['precio_venta3'] ?? null,
            'stockActual'   => 0,
            'stockMinimo'   => $validated['stockMinimo'],
            'proveedor_id'  => $validated['proveedor_id'],
            'estado'        => 1,
            'registrado_por'=> Auth::id(),
        ]);

        return response()->json([
            'id'           => $producto->id,
            'nombre'       => $producto->nombre,
            'precio_compra'=> 0,
            'stockActual'  => 0,
        ]);
    }

    public function getByProveedor($id)
    {
        $productos = Producto::where('proveedor_id', $id)->get(['id', 'nombre', 'precio_compra']);
        return response()->json($productos);
    }
}
