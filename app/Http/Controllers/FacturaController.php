<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Cliente;
use App\Models\Vendedor;
use App\Models\Producto;
use App\Models\CarteraCliente;
use App\Models\MovimientoStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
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
        $clientes   = Cliente::where('estado', 1)->select('id', 'nombre')->orderBy('nombre')->get();
        $vendedores = Vendedor::where('estado', 1)->select('id', 'nombre')->orderBy('nombre')->get();
        $productos  = Producto::where('estado', 1)->where('stockActual', '>', 0)
                        ->select('id', 'nombre', 'precio_venta1', 'precio_venta2', 'precio_venta3', 'stockActual')
                        ->orderBy('nombre')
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
                'fecha'                          => 'required|date|before_or_equal:tomorrow',
                'observaciones'                  => 'nullable|string',
                'detalles'                       => 'required|array|min:1',
                'detalles.*.producto_id'         => [
                    'required',
                    'exists:productos,id',
                    function ($attribute, $value, $fail) {
                        $producto = Producto::find($value);
                        if ($producto && $producto->estado == 0) {
                            $fail('Uno de los productos seleccionados está inactivo.');
                        }
                    },
                ],
                'detalles.*.cantidad'        => 'required|numeric|min:1',
                'detalles.*.precio_unitario' => 'required|numeric|min:0',
            ]);

            // Calcular subtotal, IVA (19%) y total server-side
            $subtotal = collect($validated['detalles'])->sum(fn($d) => $d['cantidad'] * $d['precio_unitario']);
            $iva      = round($subtotal * Factura::IVA_RATE, 2);
            $total    = $subtotal + $iva;

            $modalidad = is_array($request->input('modalidad_pago'))
                ? $request->input('modalidad_pago')[0]
                : $request->input('modalidad_pago');
            $esContado = $modalidad === 'contado';

            $factura = Factura::create([
                'cliente_id'     => $request->cliente_id,
                'vendedor_id'    => $request->vendedor_id,
                'fecha'          => $request->fecha,
                'subtotal'       => $subtotal,
                'iva'            => $iva,
                'total'          => $total,
                'estado'         => $esContado ? 1 : 0,
                'registrado_por' => auth()->id(),
                'observaciones'  => $request->observaciones,
            ]);

            foreach ($validated['detalles'] as $detalle) {
                $producto = Producto::find($detalle['producto_id']);

                if ($producto->estado == 0) {
                    throw new Exception("El producto: {$producto->nombre} está inactivo.");
                }

                if ($producto->stockActual < $detalle['cantidad']) {
                    throw new Exception("No hay suficiente stock para: {$producto->nombre}");
                }

                $factura->detallesFactura()->create([
                    'producto_id'       => $detalle['producto_id'],
                    'cantidad_producto'  => $detalle['cantidad'],
                    'precio_unitario'    => $detalle['precio_unitario'],
                    'subtotal'           => $detalle['cantidad'] * $detalle['precio_unitario'],
                ]);

                $stockAntes = $producto->stockActual;
                $producto->stockActual -= $detalle['cantidad'];
                $producto->save();

                MovimientoStock::create([
                    'producto_id'     => $producto->id,
                    'tipo'            => 'salida',
                    'cantidad'        => $detalle['cantidad'],
                    'stock_antes'     => $stockAntes,
                    'stock_despues'   => $producto->stockActual,
                    'referencia_tipo' => 'factura',
                    'referencia_id'   => $factura->id,
                    'registrado_por'  => auth()->id(),
                ]);
            }

            CarteraCliente::create([
                'factura_id'       => $factura->id,
                'monto_total'      => $total,
                'saldo_pendiente'  => $esContado ? 0 : $total,
                'estado'           => true,
                'fecha_vencimiento'=> $esContado
                    ? \Carbon\Carbon::parse($request->fecha)
                    : \Carbon\Carbon::parse($request->fecha)->addDays(30),
            ]);

            DB::commit();

            return redirect()->route('facturas.index')
                ->with('success', 'Factura #' . $factura->id . ' creada. Subtotal: $' . number_format($subtotal, 0, ',', '.') . ' + IVA (19%): $' . number_format($iva, 0, ',', '.') . ' = Total: $' . number_format($total, 0, ',', '.'));

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return redirect()->back()->withErrors($e->validator)->withInput();

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al crear factura: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Error al crear la factura: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function edit(Factura $factura)
    {
        $clientes   = Cliente::where('estado', 1)->get();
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
            'fecha'         => 'required|date',
            'estado'        => 'required|boolean',
            'observaciones' => 'nullable|string',
        ]);

        $factura->update($request->only(['cliente_id', 'vendedor_id', 'fecha', 'estado', 'observaciones']));

        return redirect()->route('facturas.index')->with('success', 'Factura actualizada con éxito');
    }

    public function destroy(Factura $factura)
    {
        DB::beginTransaction();

        try {
            foreach ($factura->detallesFactura as $detalle) {
                $producto = Producto::find($detalle->producto_id);
                if ($producto) {
                    $producto->stockActual += $detalle->cantidad_producto;
                    $producto->save();
                }
            }

            CarteraCliente::where('factura_id', $factura->id)->delete();
            $factura->detallesFactura()->delete();
            $factura->delete();

            DB::commit();

            return redirect()->route('facturas.index')->with('successMsg', 'El registro se eliminó exitosamente');

        } catch (QueryException $e) {
            DB::rollBack();
            Log::error('Error al eliminar la factura: ' . $e->getMessage());
            return redirect()->route('facturas.index')->withErrors('El registro tiene información relacionada. Comuníquese con el Administrador');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error inesperado al eliminar la factura: ' . $e->getMessage());
            return redirect()->route('facturas.index')->withErrors('Error inesperado al eliminar. Comuníquese con el Administrador');
        }
    }

    public function cambioestadofactura(Request $request)
    {
        $request->validate([
            'id'     => 'required|exists:facturas,id',
            'estado' => 'required|boolean',
        ]);

        try {
            $factura = Factura::findOrFail($request->id);

            if ((int)$request->estado === 0) {
                $pagada = CarteraCliente::where('factura_id', $factura->id)
                    ->where('saldo_pendiente', '<=', 0)
                    ->exists();
                if ($pagada) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Esta factura ya fue cancelada. No es posible revertir su estado de pago.',
                    ]);
                }
            }

            $factura->estado = $request->estado;
            $factura->save();

            return response()->json(['success' => true, 'message' => 'Estado actualizado correctamente']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error al cambiar el estado: ' . $e->getMessage()]);
        }
    }

    public function show(Factura $factura)
    {
        $factura->load(['cliente', 'vendedor', 'detallesFactura.producto', 'usuario']);
        return view('facturas.show', compact('factura'));
    }

    public function generatePDF($id)
    {
        $factura = Factura::with(['cliente', 'vendedor', 'detallesFactura.producto', 'usuario'])->findOrFail($id);
        $pdf = Pdf::loadView('facturas.pdf', compact('factura'))->setPaper('letter');
        return $pdf->stream('factura_' . $factura->id . '.pdf');
    }
}
