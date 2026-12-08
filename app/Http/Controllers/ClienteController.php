<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroCatalogoRequest;
use App\Models\Cliente;
use App\Support\ExportadorListado;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ClienteController extends Controller
{
    public function index(FiltroCatalogoRequest $request)
    {
        $filtros = $request->filtros();
        $consulta = Cliente::filtrarListado($filtros);

        if ($formato = $request->exportar()) {
            return ExportadorListado::responder($formato, 'Reporte de clientes', [
                ['titulo' => 'ID', 'ancho' => 6], ['titulo' => 'Nombre', 'ancho' => 30], ['titulo' => 'Tienda', 'ancho' => 24],
                ['titulo' => 'NIT / Doc', 'ancho' => 14], ['titulo' => 'Teléfono', 'ancho' => 14], ['titulo' => 'Dirección', 'ancho' => 30],
                ['titulo' => 'Correo', 'ancho' => 26], ['titulo' => 'Plazo crédito', 'ancho' => 10], ['titulo' => 'Estado', 'ancho' => 10],
            ], $consulta->orderBy('nombre')->get()->map(fn (Cliente $c) => [
                $c->id, $c->nombre, $c->nombre_tienda, $c->nit, $c->telefono, $c->direccion, $c->correo_electronico,
                $c->plazo_credito_dias.' días', $c->estado ? 'Activo' : 'Inactivo',
            ]), $request->resumen(), 'clientes_'.now()->format('Y-m-d'));
        }

        return view('clientes.index', [
            'clientes' => $consulta->orderBy('nombre')->paginate(self::POR_PAGINA)->withQueryString(),
            'indicadores' => [
                'total' => Cliente::count(),
                'activos' => Cliente::where('estado', 1)->count(),
                'inactivos' => Cliente::where('estado', 0)->count(),
            ],
            'filtros' => $filtros,
        ]);
    }

    public function create()
    {
        return view('clientes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'nombre_tienda' => 'required|string|max:255',
            'tipo_persona' => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit' => 'required|string|max:50|unique:clientes,nit',
            'telefono' => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'direccion' => 'nullable|string|max:255',
            'municipio' => 'nullable|string|max:100',
            'plazo_credito_dias' => 'required|integer|min:0|max:365',
            'estado' => 'required|boolean',
        ]);

        try {
            Cliente::create([
                'nombre' => $request->nombre,
                'nombre_tienda' => $request->nombre_tienda,
                'tipo_persona' => $request->tipo_persona,
                'regimen_tributario' => $request->regimen_tributario,
                'nit' => $request->nit,
                'telefono' => $request->telefono,
                'correo_electronico' => $request->correo_electronico,
                'direccion' => $request->direccion,
                'municipio' => $request->municipio,
                'plazo_credito_dias' => $request->plazo_credito_dias,
                'estado' => $request->estado,
                'registrado_por' => Auth::id(),
            ]);

            return redirect()->route('clientes.index')->with('successMsg', 'Cliente registrado exitosamente.');
        } catch (Exception $e) {
            Log::error('Error al crear cliente: '.$e->getMessage());

            return redirect()->back()->withErrors('Ocurrió un error al guardar el cliente.')->withInput();
        }
    }

    public function show($id)
    {
        $cliente = Cliente::findOrFail($id);

        return view('clientes.show', compact('cliente'));
    }

    public function edit($id)
    {
        $cliente = Cliente::findOrFail($id);

        return view('clientes.edit', compact('cliente'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'nombre_tienda' => 'required|string|max:255',
            'tipo_persona' => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit' => 'required|string|max:50|unique:clientes,nit,'.$id,
            'telefono' => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'direccion' => 'nullable|string|max:255',
            'municipio' => 'nullable|string|max:100',
            'plazo_credito_dias' => 'required|integer|min:0|max:365',
            'estado' => 'required|in:0,1',
        ]);

        try {
            $cliente = Cliente::findOrFail($id);
            $cliente->update([
                'nombre' => $request->nombre,
                'nombre_tienda' => $request->nombre_tienda,
                'tipo_persona' => $request->tipo_persona,
                'regimen_tributario' => $request->regimen_tributario,
                'nit' => $request->nit,
                'telefono' => $request->telefono,
                'correo_electronico' => $request->correo_electronico,
                'direccion' => $request->direccion,
                'municipio' => $request->municipio,
                'plazo_credito_dias' => $request->plazo_credito_dias,
                'estado' => $request->estado,
            ]);

            return redirect()->route('clientes.index')->with('successMsg', 'Cliente actualizado exitosamente.');
        } catch (Exception $e) {
            Log::error('Error al actualizar cliente: '.$e->getMessage());

            return redirect()->back()->withErrors('Ocurrió un error al actualizar el cliente.')->withInput();
        }
    }

    public function destroy(Cliente $cliente)
    {
        try {
            $cliente->delete();

            return redirect()->route('clientes.index')->with('successMsg', 'Cliente eliminado exitosamente.');
        } catch (QueryException $e) {
            Log::error('Error al eliminar cliente: '.$e->getMessage());

            return redirect()->route('clientes.index')->withErrors('El cliente tiene información relacionada y no puede ser eliminado.');
        } catch (Exception $e) {
            Log::error('Error inesperado al eliminar cliente: '.$e->getMessage());

            return redirect()->route('clientes.index')->withErrors('Error inesperado al eliminar el cliente.');
        }
    }

    public function cambioestadocliente(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:clientes,id',
            'estado' => 'required|boolean',
        ]);

        $cliente = Cliente::findOrFail($validated['id']);
        $cliente->estado = $validated['estado'];
        $cliente->save();

        return response()->json(['success' => true, 'message' => 'Estado actualizado correctamente.']);
    }
}
