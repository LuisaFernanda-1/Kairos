<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cliente;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Exception;
use Illuminate\Support\Facades\Auth;

class ClienteController extends Controller
{
    public function index()
    {
        $clientes = Cliente::all();
        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        return view('clientes.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'             => 'required|string|max:255',
            'nombre_tienda'      => 'required|string|max:255',
            'tipo_persona'       => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit'                => 'required|string|max:50|unique:clientes,nit',
            'telefono'           => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'direccion'          => 'nullable|string|max:255',
            'municipio'          => 'nullable|string|max:100',
            'estado'             => 'required|boolean',
        ]);

        try {
            Cliente::create([
                'nombre'             => $request->nombre,
                'nombre_tienda'      => $request->nombre_tienda,
                'tipo_persona'       => $request->tipo_persona,
                'regimen_tributario' => $request->regimen_tributario,
                'nit'                => $request->nit,
                'telefono'           => $request->telefono,
                'correo_electronico' => $request->correo_electronico,
                'direccion'          => $request->direccion,
                'municipio'          => $request->municipio,
                'estado'             => $request->estado,
                'registrado_por'     => Auth::id(),
            ]);

            return redirect()->route('clientes.index')->with('successMsg', 'Cliente registrado exitosamente.');
        } catch (Exception $e) {
            Log::error('Error al crear cliente: ' . $e->getMessage());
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
            'nombre'             => 'required|string|max:255',
            'nombre_tienda'      => 'required|string|max:255',
            'tipo_persona'       => 'required|in:Natural,Jurídica',
            'regimen_tributario' => 'required|string|max:100',
            'nit'                => 'required|string|max:50|unique:clientes,nit,' . $id,
            'telefono'           => 'nullable|string|max:20',
            'correo_electronico' => 'nullable|email|max:255',
            'direccion'          => 'nullable|string|max:255',
            'municipio'          => 'nullable|string|max:100',
            'estado'             => 'required|in:0,1',
        ]);

        try {
            $cliente = Cliente::findOrFail($id);
            $cliente->update([
                'nombre'             => $request->nombre,
                'nombre_tienda'      => $request->nombre_tienda,
                'tipo_persona'       => $request->tipo_persona,
                'regimen_tributario' => $request->regimen_tributario,
                'nit'                => $request->nit,
                'telefono'           => $request->telefono,
                'correo_electronico' => $request->correo_electronico,
                'direccion'          => $request->direccion,
                'municipio'          => $request->municipio,
                'estado'             => $request->estado,
            ]);

            return redirect()->route('clientes.index')->with('successMsg', 'Cliente actualizado exitosamente.');
        } catch (Exception $e) {
            Log::error('Error al actualizar cliente: ' . $e->getMessage());
            return redirect()->back()->withErrors('Ocurrió un error al actualizar el cliente.')->withInput();
        }
    }

    public function destroy(Cliente $cliente)
    {
        try {
            $cliente->delete();
            return redirect()->route('clientes.index')->with('successMsg', 'Cliente eliminado exitosamente.');
        } catch (QueryException $e) {
            Log::error('Error al eliminar cliente: ' . $e->getMessage());
            return redirect()->route('clientes.index')->withErrors('El cliente tiene información relacionada y no puede ser eliminado.');
        } catch (Exception $e) {
            Log::error('Error inesperado al eliminar cliente: ' . $e->getMessage());
            return redirect()->route('clientes.index')->withErrors('Error inesperado al eliminar el cliente.');
        }
    }

    public function cambioestadocliente(Request $request)
    {
        $cliente = Cliente::find($request->id);
        $cliente->estado = $request->estado;
        $cliente->save();
    }
}
