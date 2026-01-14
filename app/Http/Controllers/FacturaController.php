<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Cliente;
use App\Models\Vendedor;
use App\Models\Producto;
use App\Models\CarteraCliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;

class FacturaController extends Controller
{
    public function index()
    {
        $facturas = Factura::with(['vendedor', 'detallesFactura.producto'])->get();
        return view('facturas.index', compact('facturas'));
    }

    public function create()
    {
        // Solo clientes activos (estado = 1)
        $clientes = Cliente::where('estado', 1)->get();

        // Solo vendedores activos
        $vendedores = Vendedor::where('estado', 1)->get();

        // Solo productos activos y con stock disponible
        $productos = Producto::where('estado', 1)
            ->where('stockActual', '>', 0)
            ->get();

        return view('facturas.create', compact('clientes', 'vendedores', 'productos'));
    }

    public function store(Request $request)
    {
        DB::beginTransaction();

        try {
            $validated = $request->validate([
                'cliente_id' => [
                    'required',
                    'exists:clientes,id',
                    function ($attribute, $value, $fail) {
                        $cliente = Cliente::find($value);
                        if ($cliente && $cliente->estado == 0) {
                            $fail('El cliente seleccionado está inactivo.');
                        }
                    },
                ],
                'vendedor_id' => [
                    'nullable',
                    'exists:vendedores,id',
                    function ($attribute, $value, $fail) {
                        if ($value) {
                            $vendedor = Vendedor::find($value);
                            if ($vendedor && $vendedor->estado == 0) {
                                $fail('El vendedor seleccionado está inactivo.');
                            }
                        }
                    },
                ],
                'fecha' => 'required|date',
                'total' => 'required|numeric|min:0',
                'observaciones' => 'nullable|string',
                'detalles' => 'required|array|min:1',
                'detalles.*.producto_id' => [
                    'required',
                    'exists:productos,id',
                    function ($attribute, $value, $fail) {
                        $producto = Producto::find($value);
                        if ($producto && $producto->estado == 0) {
                            $fail('Uno de los productos seleccionados está inactivo.');
                        }
                    },
                ],
                'detalles.*.cantidad' => 'required|numeric|min:1',
                'detalles.*.precio_unitario' => 'required|numeric|min:0',
            ]);

            $factura = Factura::create([
                'cliente_id' => $request->cliente_id,
                'vendedor_id' => $request->vendedor_id,
                'fecha' => $request->fecha,
                'total' => $request->total,
                'estado' => 1,
                'registrado_por' => auth()->id(),
                'observaciones' => $request->observaciones,
            ]);

            foreach ($validated['detalles'] as $detalle) {
                $producto = Producto::find($detalle['producto_id']);

                // Verificar que el producto esté activo
                if ($producto->estado == 0) {
                    throw new \Exception("El producto: {$producto->nombre} está inactivo.");
                }

                if ($producto->stockActual < $detalle['cantidad']) {
                    throw new \Exception("No hay suficiente stock para el producto: {$producto->nombre}");
                }

                $factura->detallesFactura()->create([
                    'producto_id' => $detalle['producto_id'],
                    'cantidad_producto' => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                    'subtotal' => $detalle['cantidad'] * $detalle['precio_unitario'],
                ]);

                $producto->stockActual -= $detalle['cantidad'];
                $producto->save();
            }

            CarteraCliente::create([
                'factura_id' => $factura->id,
                'saldo_pendiente' => $factura->total,
                'estado' => true
            ]);

            DB::commit();

            return redirect()->route('facturas.index')
                ->with('success', 'Factura creada correctamente con ID: ' . $factura->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return redirect()->back()
                ->withErrors($e->validator)
                ->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al crear factura: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Error al crear la factura: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit(Factura $factura)
    {
        // Solo clientes y vendedores activos para edición
        $clientes = Cliente::where('estado', 1)->get();
        $vendedores = Vendedor::where('estado', 1)->get();

        return view('facturas.edit', compact('factura', 'clientes', 'vendedores'));
    }

    public function update(Request $request, Factura $factura)
    {
        $request->validate([
            'cliente_id' => [
                'required',
                'exists:clientes,id',
                function ($attribute, $value, $fail) {
                    $cliente = Cliente::find($value);
                    if ($cliente && $cliente->estado == 0) {
                        $fail('El cliente seleccionado está inactivo.');
                    }
                },
            ],
            'vendedor_id' => [
                'nullable',
                'exists:vendedores,id',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        $vendedor = Vendedor::find($value);
                        if ($vendedor && $vendedor->estado == 0) {
                            $fail('El vendedor seleccionado está inactivo.');
                        }
                    }
                },
            ],
            'fecha' => 'required|date',
            'total' => 'required|numeric|min:0',
            'estado' => 'required|boolean',
            'registrado_por' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
        ]);

        $factura->update($request->all());

        return redirect()->route('facturas.index')->with('success', 'Factura actualizada con éxito');
    }

    public function destroy(Factura $factura)
    {
        DB::beginTransaction();

        try {
            // Restaurar el stock de productos antes de eliminar la factura
            foreach ($factura->detallesFactura as $detalle) {
                $producto = Producto::find($detalle->producto_id);
                if ($producto) {
                    $producto->stockActual += $detalle->cantidad_producto;
                    $producto->save();
                }
            }

            // Eliminar la cartera del cliente asociada
            CarteraCliente::where('factura_id', $factura->id)->delete();

            // Eliminar los detalles de la factura
            $factura->detallesFactura()->delete();

            // Finalmente eliminar la factura
            $factura->delete();

            DB::commit();

            return redirect()->route('facturas.index')->with('successMsg', 'El registro se eliminó exitosamente');
        } catch (QueryException $e) {
            DB::rollBack();
            Log::error('Error al eliminar la factura: ' . $e->getMessage());
            return redirect()->route('facturas.index')->withErrors('El registro que desea eliminar tiene información relacionada. Comuníquese con el Administrador');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error inesperado al eliminar la factura: ' . $e->getMessage());
            return redirect()->route('facturas.index')->withErrors('Ocurrió un error inesperado al eliminar el registro. Comuníquese con el Administrador');
        }
    }

    public function cambioestadofactura(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:facturas,id',
            'estado' => 'required|boolean'
        ]);

        try {
            $factura = Factura::findOrFail($request->id);
            $factura->estado = $request->estado;
            $factura->save();

            return response()->json([
                'success' => true,
                'message' => 'Estado de la factura actualizado correctamente'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al cambiar el estado: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show(Factura $factura)
    {

        $factura->load([
            'cliente',
            'vendedor',
            'detallesFactura.producto',
            'usuario' // Si tienes relación con el usuario
        ]);

        return view('facturas.show', compact('factura'));
    }

    public function generatePDF($id)
    {
        $factura = Factura::with([
            'cliente',
            'vendedor',
            'detallesFactura.producto',
            'usuario' // Si tienes relación con el usuario
        ])->findOrFail($id);

        $pdf = Pdf::loadView('facturas.pdf', compact('factura'))->setPaper('letter');

        return $pdf->stream('factura_' . $factura->id . '.pdf');
    }
}
