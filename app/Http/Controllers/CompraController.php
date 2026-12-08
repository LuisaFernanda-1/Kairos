<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\FiltroComprasRequest;
use App\Http\Requests\StoreCompraRequest;
use App\Models\Abono;
use App\Models\CarteraProveedor;
use App\Models\Compra;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\CompraService;
use App\Support\ExportadorListado;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class CompraController extends Controller
{
    public function index(FiltroComprasRequest $request)
    {
        $filtros = $request->filtros();
        $consulta = Compra::with(['proveedor', 'carteraProveedor'])->filtrarListado($filtros);

        if ($formato = $request->exportar()) {
            $compras = $consulta->orderBy('id')->get();

            return ExportadorListado::responder($formato, 'Reporte de compras', [
                ['titulo' => 'Número', 'ancho' => 10], ['titulo' => 'Fecha', 'tipo' => 'fecha', 'ancho' => 12],
                ['titulo' => 'Proveedor', 'ancho' => 34], ['titulo' => 'Total', 'tipo' => 'dinero', 'ancho' => 14],
                ['titulo' => 'Saldo', 'tipo' => 'dinero', 'ancho' => 14], ['titulo' => 'Estado', 'ancho' => 12],
            ], $compras->map(fn (Compra $c) => [
                $c->numero_formateado,
                \Carbon\Carbon::parse($c->fecha_compra),
                $c->proveedor->nombre ?? '—',
                (float) $c->total_compra,
                (float) ($c->carteraProveedor->saldo_pendiente ?? 0),
                $c->estadoListado(),
                '_anulada' => $c->estadoListado() === 'Anulada',
            ]), $request->resumen(), 'compras_'.now()->format('Y-m-d'));
        }

        return view('compras.index', [
            'compras' => $consulta->orderByDesc('id')->paginate(self::POR_PAGINA)->withQueryString(),
            'indicadores' => Compra::indicadores(),
            'filtros' => $filtros,
        ]);
    }

    public function create()
    {
        $proveedores = Proveedor::where('estado', 1)->select('id', 'nombre')->orderBy('nombre')->get();
        $productos = Producto::where('estado', 1)
            ->select('id', 'nombre', 'precio_compra', 'proveedor_id', 'stockActual')
            ->orderBy('nombre')
            ->get();

        return view('compras.create', compact('proveedores', 'productos'));
    }

    public function store(StoreCompraRequest $request, CompraService $servicio)
    {
        try {
            $compra = $servicio->crear($request->datos(), auth()->id());
        } catch (ReglaNegocioException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            Log::error('Error al registrar compra', ['exception' => $e]);

            return redirect()->back()
                ->with('error', 'No se pudo registrar la compra. Intente de nuevo o contacte al administrador.')
                ->withInput();
        }

        $modo = $request->datos()['contado'] ? 'Pagado de contado' : 'Pendiente a crédito';

        return redirect()->route('compras.index')
            ->with('success', 'Compra '.$compra->numero_formateado.' registrada. Total: $'
                .number_format((float) $compra->total_compra, 0, ',', '.').' | '.$modo);
    }

    public function show(Compra $compra)
    {
        $compra->load(['proveedor', 'detallesCompra.producto', 'carteraProveedor.abonos', 'usuario']);

        return view('compras.show', compact('compra'));
    }

    public function destroy(Compra $compra)
    {
        try {
            if ($compra->anulada) {
                return redirect()->route('compras.index')
                    ->with('error', 'Esta compra ya está anulada y no puede eliminarse físicamente.');
            }

            if ($compra->hasMovimientosStock()) {
                return redirect()->route('compras.index')
                    ->with('error', 'Esta compra ya generó movimientos de stock. Debe usar "Anular" en lugar de eliminar, para revertir el stock de forma controlada.');
            }

            $cartera = $compra->carteraProveedor;

            // Cualquier abono (activo o anulado) es historial contable: no se borra físicamente.
            if ($cartera && $cartera->abonosHistorial()->exists()) {
                return redirect()->route('compras.index')
                    ->with('error', 'Esta compra tiene abonos registrados en su cartera. Use "Anular" desde la caja de la compra en lugar de eliminarla.');
            }

            // Las llaves foráneas de detalle_compras y cartera_proveedores impiden
            // borrar la compra primero: se eliminan sus dependientes en la misma transacción.
            DB::transaction(function () use ($compra, $cartera) {
                $cartera?->delete();
                $compra->detallesCompra()->get()->each->delete();
                $compra->delete();
            });

            return redirect()->route('compras.index')->with('successMsg', 'El registro se eliminó exitosamente');
        } catch (QueryException $e) {
            Log::error('Error al eliminar la compra: '.$e->getMessage());

            return redirect()->route('compras.index')->withErrors('El registro tiene información relacionada. Comuníquese con el Administrador');
        } catch (\Exception $e) {
            Log::error('Error inesperado al eliminar la compra: '.$e->getMessage());

            return redirect()->route('compras.index')->withErrors('Error inesperado al eliminar. Comuníquese con el Administrador');
        }
    }

    public function anular(Request $request, string $id)
    {
        $request->validate([
            'motivo' => 'required|string|min:3|max:500',
        ]);

        $compra = Compra::with(['detallesCompra.producto', 'carteraProveedor.abonos'])->findOrFail($id);

        if ($compra->anulada) {
            return redirect()->back()
                ->with('error', 'Esta compra ya fue anulada anteriormente.');
        }

        $cartera = $compra->carteraProveedor;

        if ($cartera && $cartera->tieneAbonosActivos()) {
            return redirect()->back()
                ->with('error', 'Esta compra tiene abonos registrados. Anúlalos primero desde '
                    .'Cartera de Proveedores antes de anular la compra.');
        }

        DB::beginTransaction();

        try {
            // Revisa de nuevo con la fila bloqueada: dos anulaciones simultáneas no pueden revertir el stock dos veces.
            if (Compra::whereKey($compra->id)->lockForUpdate()->value('anulada')) {
                DB::rollBack();

                return redirect()->back()
                    ->with('error', 'Esta compra ya fue anulada anteriormente.');
            }

            // Relee el stock bloqueado: entre la carga de la compra y este punto pudo haber ventas.
            $productos = Producto::whereIn('id', $compra->detallesCompra->pluck('producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($compra->detallesCompra as $detalle) {
                $producto = $productos->get($detalle->producto_id);

                if (! $producto) {
                    continue;
                }

                $cantidad = (float) $detalle->cantidad;

                if ((float) $producto->stockActual < $cantidad) {
                    throw new ReglaNegocioException(
                        "No se puede revertir el stock del producto '{$producto->nombre}': "
                        .'el stock actual ('.number_format($producto->stockActual, 0).') es menor a la '
                        .'cantidad por revertir ('.number_format($cantidad, 0).'). '
                        .'El stock ya fue vendido o consumido y no es seguro revertir la compra.'
                    );
                }

                $stockAntes = (float) $producto->stockActual;
                $producto->stockActual = $stockAntes - $cantidad;
                $producto->save();

                MovimientoStock::create([
                    'producto_id' => $producto->id,
                    'tipo' => 'ajuste',
                    'cantidad' => $cantidad,
                    'stock_antes' => $stockAntes,
                    'stock_despues' => $producto->stockActual,
                    'referencia_tipo' => 'anulacion_compra',
                    'referencia_id' => $compra->id,
                    'observaciones' => 'Anulación de compra #'.$compra->id.': '.$request->motivo,
                    'registrado_por' => auth()->id(),
                ]);
            }

            if ($cartera) {
                $cartera->anular();
            }

            $compra->anulada = true;
            $compra->fecha_anulacion = now();
            $compra->motivo_anulacion = $request->motivo;
            $compra->save();

            DB::commit();

            return redirect()->route('compras.index')
                ->with('success', 'Compra #'.$compra->id.' anulada correctamente. '
                    .'El stock fue revertido y la cartera quedó cerrada.');
        } catch (ReglaNegocioException $e) {
            DB::rollBack();

            return redirect()->back()->with('error', 'No se pudo anular la compra: '.$e->getMessage())->withInput();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al anular compra', ['compra_id' => $id, 'exception' => $e]);

            return redirect()->back()
                ->with('error', 'No se pudo anular la compra. Intente de nuevo o contacte al administrador.')
                ->withInput();
        }
    }

    public function cambioestadocompra(Request $request)
    {
        // estado: 1 = pagada, 0 = pendiente (ver CarteraProveedor::recalcular).
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:compras,id',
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
            $compra = Compra::with('carteraProveedor')->findOrFail($request->id);
            $cartera = $compra->carteraProveedor;
            $marcarPagada = (int) $request->estado === 1;

            // Una compra anulada deja su cartera en saldo 0 sin haberse pagado: su estado no se toca.
            if ($compra->anulada) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede cambiar el estado: la compra #'.$compra->id.' está anulada.',
                ], 422);
            }

            // Toda compra (también la de contado, con saldo 0) crea su cartera al registrarse.
            // Sin cartera no hay saldo contra el cual validar, así que no se permite el cambio.
            if (! $cartera) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede cambiar el estado: la compra no tiene cartera asociada '
                        .'y no es posible verificar su saldo. Comuníquese con el administrador.',
                ], 422);
            }

            // El estado siempre se deriva del saldo: solo se acepta el que corresponde.
            $saldo = (float) $cartera->saldo_pendiente;

            if ($marcarPagada && $saldo > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede marcar como pagada: la compra tiene un saldo pendiente de $'
                        .number_format($saldo, 2).'. Registre los abonos correspondientes en la cartera de proveedores.',
                ], 422);
            }

            if (! $marcarPagada && $saldo <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se puede marcar como pendiente: la compra no tiene saldo pendiente. '
                        .'Si un abono se registró por error, anúlelo desde el detalle de la cartera.',
                ], 422);
            }

            $compra->estado = (int) $request->estado;
            $compra->save();

            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado correctamente.',
            ]);
        } catch (\Exception $e) {
            Log::error('Error al cambiar el estado de la compra: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al cambiar el estado de la compra.',
            ], 500);
        }
    }

    public function pagarCompra(Request $request, string $id)
    {
        $request->validate([
            'metodo_pago' => 'required|in:efectivo,transferencia,cheque,tarjeta',
            'monto' => 'nullable|numeric|min:0.01',
            'clave_envio' => 'nullable|string|max:64',
            'fecha_pago' => Abono::REGLA_FECHA_PAGO,
        ], ['fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.']);

        try {
            return DB::transaction(function () use ($request, $id) {
                $compra = Compra::findOrFail($id);

                // Bloquea la cartera: dos pagos simultáneos no pueden partir del mismo saldo.
                $cartera = CarteraProveedor::where('compra_id', $compra->id)->lockForUpdate()->first();

                // El mismo envío repetido (doble clic, reintento) no registra otro abono.
                if (Abono::claveYaUsada($request->clave_envio)) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Este pago ya había sido registrado. No se registró de nuevo.',
                    ]);
                }

                if ($compra->anulada) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La compra está anulada: no admite pagos.',
                    ], 422);
                }

                if (! $cartera || $cartera->saldo_pendiente <= 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Esta compra no tiene saldo pendiente para registrar como abono.',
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
                if ($error = Abono::fechaPagoInvalida($fechaPago, $compra->fecha_compra, 'compra')) {
                    return response()->json(['success' => false, 'message' => $error], 422);
                }

                Abono::create([
                    'carterable_type' => CarteraProveedor::class,
                    'carterable_id' => $cartera->id,
                    'monto' => $montoPago,
                    'fecha_pago' => $fechaPago,
                    'metodo_pago' => $request->metodo_pago,
                    'observacion' => $request->observacion ?: 'Pago registrado desde Compras',
                    'clave_envio' => $request->clave_envio,
                    'registrado_por' => auth()->id(),
                ]);

                $cartera->saldo_pendiente = $cartera->saldo_pendiente - $montoPago;
                $cartera->recalcular();

                return response()->json([
                    'success' => true,
                    'message' => $cartera->saldo_pendiente <= 0
                        ? 'Compra '.$compra->numero_formateado.' marcada como PAGADA. Abono de $'
                            .number_format($montoPago, 2).' registrado.'
                        : 'Abono de $'.number_format($montoPago, 2).' registrado en la compra '.$compra->numero_formateado
                            .'. Saldo pendiente: $'.number_format($cartera->saldo_pendiente, 2).'.',
                ]);
            });
        } catch (Exception $e) {
            Log::error('Error al registrar pago de compra', ['compra_id' => $id, 'monto' => $request->monto, 'exception' => $e]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo registrar el pago. Intente de nuevo o contacte al administrador.',
            ], 500);
        }
    }

    public function generatePDF($id)
    {
        $compra = Compra::with(['proveedor', 'detallesCompra.producto'])->findOrFail($id);
        $pdf = Pdf::loadView('compras.pdf', compact('compra'))->setPaper('letter');

        return $pdf->stream('compra_'.$compra->id.'.pdf');
    }

    public function productosPorProveedor($proveedorId)
    {
        $productos = Producto::where('proveedor_id', $proveedorId)
            ->where('estado', 1)
            ->select('id', 'nombre', 'precio_compra', 'stockActual')
            ->orderBy('nombre')
            ->get();

        return response()->json($productos);
    }
}
