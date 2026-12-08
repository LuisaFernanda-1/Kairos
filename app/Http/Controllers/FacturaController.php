<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\FiltroFacturasRequest;
use App\Http\Requests\StoreFacturaRequest;
use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Vendedor;
use App\Services\FacturaService;
use App\Support\Iva;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class FacturaController extends Controller
{
    public function index(FiltroFacturasRequest $request)
    {
        // Mismos filtros y misma consulta que las exportaciones (FacturaExportacionController).
        $filtros = $request->filtros();
        $facturas = Factura::with(['cliente', 'vendedor', 'carteraCliente'])
            ->filtrarListado($filtros)
            ->orderByRaw('COALESCE(numero, id) DESC')->orderByDesc('id')
            ->paginate(self::POR_PAGINA)->withQueryString();

        return view('facturas.index', [
            'facturas' => $facturas,
            // Los indicadores de arriba son de todas las facturas, no del filtro.
            'indicadores' => Factura::indicadores(),
            'filtros' => $filtros,
            'limiteImpresion' => FacturaExportacionController::LIMITE_IMPRESION,
        ]);
    }

    public function create()
    {
        $clientes = Cliente::where('estado', 1)->select('id', 'nombre')->orderBy('nombre')->get();
        $vendedores = Vendedor::where('estado', 1)->select('id', 'nombre')->orderBy('nombre')->get();
        $productos = Producto::where('estado', 1)->where('stockActual', '>', 0)
            ->select('id', 'nombre', 'precio_venta1', 'precio_venta2', 'precio_venta3', 'stockActual')
            ->orderBy('nombre')
            ->get();

        return view('facturas.create', compact('clientes', 'vendedores', 'productos'));
    }

    public function store(StoreFacturaRequest $request, FacturaService $servicio)
    {
        try {
            $factura = $servicio->crear($request->datos(), auth()->id());
        } catch (ReglaNegocioException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        } catch (Exception $e) {
            Log::error('Error al crear factura', ['exception' => $e]);

            return redirect()->back()
                ->with('error', 'No se pudo crear la factura. Intente de nuevo o contacte al administrador.')
                ->withInput();
        }

        $cop = fn ($v) => '$'.number_format((float) $v, 0, ',', '.');

        return redirect()->route('facturas.index')
            ->with('success', 'Factura '.$factura->numero_formateado.' creada. Total (IVA incluido): '.$cop($factura->total)
                .' | Base gravable: '.$cop($factura->subtotal).' + IVA ('.Iva::etiqueta((float) $factura->iva_tarifa).'): '.$cop($factura->iva));
    }

    /**
     * Corrige datos no contables de la factura (cliente, vendedor, fecha, observaciones).
     * No toca montos, líneas, stock ni cartera: para eso se anula y se factura de nuevo.
     */
    public function update(Request $request, Factura $factura)
    {
        if ($factura->anulada) {
            return redirect()->route('facturas.index')
                ->withErrors('La factura '.$factura->numero_formateado.' está anulada y no se puede modificar.');
        }

        // Con pagos registrados (aunque estén anulados), la deuda ya es de ese cliente:
        // cambiarlo movería los pagos a otra persona. Se anula la factura y se hace una nueva.
        if ((int) $request->input('cliente_id') !== (int) $factura->cliente_id
            && $factura->carteraCliente?->abonosHistorial()->exists()) {
            return redirect()->route('facturas.index')
                ->withErrors('No se puede cambiar el cliente de la factura '.$factura->numero_formateado
                    .' porque tiene pagos registrados. Anúlela y registre una nueva factura.');
        }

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
            'fecha' => ['required', 'date', 'before_or_equal:'.now()->endOfDay()->toDateTimeString()],
            'observaciones' => 'nullable|string',
        ]);

        // El estado no se edita a mano: lo decide CarteraCliente::recalcular() según el saldo.
        $factura->update($request->only(['cliente_id', 'vendedor_id', 'fecha', 'observaciones']));

        return redirect()->route('facturas.index')->with('success', 'Factura actualizada con éxito');
    }

    /**
     * Las facturas no se eliminan: se anulan. Queda el documento (y su número) con
     * motivo, fecha y usuario; el stock vuelve al inventario con su registro en el
     * kardex y la cartera se cierra. Los abonos activos deben anularse antes.
     */
    public function anular(Request $request, string $id)
    {
        $request->validate([
            'motivo' => 'required|string|min:3|max:500',
        ]);

        try {
            $error = DB::transaction(function () use ($request, $id) {
                $factura = Factura::with(['detallesFactura', 'carteraCliente'])->lockForUpdate()->findOrFail($id);

                if ($factura->anulada) {
                    return 'Esta factura ya fue anulada anteriormente.';
                }

                $cartera = $factura->carteraCliente;

                if ($cartera && $cartera->tieneAbonosActivos()) {
                    return 'Esta factura tiene abonos registrados. Anúlelos primero desde Cartera de Clientes antes de anular la factura.';
                }

                // Bloqueo en orden de id para que dos operaciones simultáneas no se crucen.
                $productos = Producto::whereIn('id', $factura->detallesFactura->pluck('producto_id'))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                foreach ($factura->detallesFactura as $detalle) {
                    $producto = $productos->get($detalle->producto_id);

                    if (! $producto) {
                        continue;
                    }

                    $stockAntes = $producto->stockActual;
                    $producto->stockActual += $detalle->cantidad_producto;
                    $producto->save();

                    MovimientoStock::create([
                        'producto_id' => $producto->id,
                        'tipo' => 'entrada',
                        'cantidad' => $detalle->cantidad_producto,
                        'stock_antes' => $stockAntes,
                        'stock_despues' => $producto->stockActual,
                        'referencia_tipo' => 'anulacion_factura',
                        'referencia_id' => $factura->id,
                        'observaciones' => 'Anulación de factura '.$factura->numero_formateado.': '.$request->motivo,
                        'registrado_por' => auth()->id(),
                    ]);
                }

                $cartera?->anular();

                $factura->anulada = true;
                $factura->fecha_anulacion = now();
                $factura->motivo_anulacion = $request->motivo;
                $factura->anulada_por = auth()->id();
                $factura->estado = 0;
                $factura->save();

                return null;
            });
        } catch (Exception $e) {
            Log::error('Error al anular la factura', ['factura_id' => $id, 'exception' => $e]);

            return redirect()->route('facturas.index')
                ->withErrors('No se pudo anular la factura. Intente de nuevo o contacte al administrador.');
        }

        if ($error) {
            return redirect()->route('facturas.index')->withErrors($error);
        }

        return redirect()->route('facturas.index')
            ->with('successMsg', 'Factura '.Factura::findOrFail($id)->numero_formateado.' anulada. El stock se devolvió al inventario y la cartera quedó cerrada.');
    }

    public function cambioestadofactura(Request $request)
    {
        // estado: 1 = pagada, 0 = pendiente (ver CarteraCliente::recalcular).
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:facturas,id',
            'estado' => 'required|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos para cambiar el estado.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $factura = Factura::with('carteraCliente')->findOrFail($request->id);
            $cartera = $factura->carteraCliente;
            $marcarPagada = (int) $request->estado === 1;

            // Una factura anulada deja su cartera en saldo 0 sin haberse pagado: su estado no se toca.
            if ($factura->anulada) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede cambiar el estado: la factura '.$factura->numero_formateado.' está anulada.',
                ], 422);
            }

            // Toda factura (también la de contado, con saldo 0) crea su cartera al registrarse.
            // Sin cartera no hay saldo contra el cual validar, así que no se permite el cambio.
            if (! $cartera) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede cambiar el estado: la factura no tiene cartera asociada '
                        .'y no es posible verificar su saldo. Comuníquese con el administrador.',
                ], 422);
            }

            // El estado siempre se deriva del saldo: solo se acepta el que corresponde.
            $saldo = (float) $cartera->saldo_pendiente;

            if ($marcarPagada && $saldo > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede marcar como pagada: la factura tiene un saldo pendiente de $'
                        .number_format($saldo, 2).'. Registre los abonos correspondientes en la cartera de clientes.',
                ], 422);
            }

            if (! $marcarPagada && $saldo <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede marcar como pendiente: la factura no tiene saldo pendiente. '
                        .'Si un abono se registró por error, anúlelo desde el detalle de la cartera.',
                ], 422);
            }

            $factura->estado = (int) $request->estado;
            $factura->save();

            return response()->json(['success' => true, 'message' => 'Estado actualizado correctamente']);
        } catch (Exception $e) {
            Log::error('Error al cambiar el estado de la factura: '.$e->getMessage());

            return response()->json(['success' => false, 'message' => 'Ocurrió un error al cambiar el estado de la factura.'], 500);
        }
    }

    public function pagarFactura(Request $request, string $id)
    {
        $request->validate([
            'metodo_pago' => 'required|in:efectivo,transferencia,cheque,tarjeta',
            'monto' => 'nullable|numeric|min:0.01',
            'clave_envio' => 'nullable|string|max:64',
            'fecha_pago' => Abono::REGLA_FECHA_PAGO,
        ], ['fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.']);

        try {
            return DB::transaction(function () use ($request, $id) {
                $factura = Factura::findOrFail($id);

                // Bloquea la cartera: dos pagos simultáneos no pueden partir del mismo saldo.
                $cartera = CarteraCliente::where('factura_id', $factura->id)->lockForUpdate()->first();

                // El mismo envío repetido (doble clic, reintento) no registra otro abono.
                if (Abono::claveYaUsada($request->clave_envio)) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Este pago ya había sido registrado. No se registró de nuevo.',
                    ]);
                }

                if ($factura->anulada) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La factura está anulada: no admite pagos.',
                    ], 422);
                }

                if (! $cartera || $cartera->saldo_pendiente <= 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Esta factura no tiene saldo pendiente para registrar como abono.',
                    ], 422);
                }

                $montoPago = $request->filled('monto')
                    ? (float) $request->monto
                    : (float) $cartera->saldo_pendiente;

                if ($montoPago > $cartera->saldo_pendiente) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El monto no puede ser mayor al saldo pendiente.',
                    ], 422);
                }

                $fechaPago = Abono::fechaPagoDe($request->fecha_pago);
                if ($error = Abono::fechaPagoInvalida($fechaPago, $factura->fecha, 'factura')) {
                    return response()->json(['success' => false, 'message' => $error], 422);
                }

                Abono::create([
                    'carterable_type' => CarteraCliente::class,
                    'carterable_id' => $cartera->id,
                    'monto' => $montoPago,
                    'fecha_pago' => $fechaPago,
                    'metodo_pago' => $request->metodo_pago,
                    'observacion' => $request->observacion ?: 'Pago registrado desde Facturación',
                    'clave_envio' => $request->clave_envio,
                    'registrado_por' => auth()->id(),
                ]);

                $cartera->saldo_pendiente = $cartera->saldo_pendiente - $montoPago;
                $cartera->recalcular();

                return response()->json([
                    'success' => true,
                    'message' => $cartera->saldo_pendiente <= 0
                        ? 'Factura '.$factura->numero_formateado.' marcada como PAGADA. Abono de $'
                            .number_format($montoPago, 2).' registrado.'
                        : 'Abono de $'.number_format($montoPago, 2).' registrado en la factura '.$factura->numero_formateado
                            .'. Saldo pendiente: $'.number_format($cartera->saldo_pendiente, 2).'.',
                ]);
            });
        } catch (Exception $e) {
            Log::error('Error al registrar pago de factura', ['factura_id' => $id, 'monto' => $request->monto, 'exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo registrar el pago. Intente de nuevo o contacte al administrador.',
            ], 500);
        }
    }

    public function show(Factura $factura)
    {
        $factura->load(['cliente', 'vendedor', 'detallesFactura.producto', 'usuario', 'carteraCliente.abonos']);

        return view('facturas.show', compact('factura'));
    }

    public function generatePDF($id)
    {
        $factura = Factura::with(['cliente', 'vendedor', 'detallesFactura.producto', 'usuario'])->findOrFail($id);
        $pdf = Pdf::loadView('facturas.pdf', compact('factura'))->setPaper('letter');

        return $pdf->stream('factura_'.$factura->id.'.pdf');
    }
}
