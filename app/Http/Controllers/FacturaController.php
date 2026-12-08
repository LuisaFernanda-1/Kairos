<?php

namespace App\Http\Controllers;

use App\Exceptions\ReglaNegocioException;
use App\Http\Requests\FiltroFacturasRequest;
use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Vendedor;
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
        $facturas = Factura::with(['cliente', 'vendedor', 'carteraCliente'])->filtrarListado($filtros)->get();

        // Los indicadores de arriba son de todas las facturas, no del filtro.
        $todas = $filtros ? Factura::with('carteraCliente')->get() : $facturas;

        return view('facturas.index', [
            'facturas' => $facturas,
            'todas' => $todas,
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

    public function store(Request $request)
    {
        DB::beginTransaction();

        try {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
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
                // Hasta el final de hoy: el campo trae hora y 'today' sería la medianoche.
                'fecha' => ['required', 'date', 'before_or_equal:'.now()->endOfDay()->toDateTimeString()],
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
                'detalles.*.cantidad' => 'required|integer|min:1', // las columnas de cantidad y stock son enteras
                'detalles.*.precio_unitario' => 'required|numeric|min:0',
                'detalles.*.descuento_tipo' => 'nullable|in:porcentaje,fijo',
                'detalles.*.descuento_valor' => 'nullable|numeric|min:0',
                'descuento_general_tipo' => 'nullable|in:porcentaje,fijo',
                'descuento_general_valor' => 'nullable|numeric|min:0',
            ], [
                'detalles.*.descuento_tipo.in' => 'El tipo de descuento por línea debe ser porcentaje o fijo.',
                'detalles.*.descuento_valor.min' => 'El descuento por línea no puede ser negativo.',
                'descuento_general_tipo.in' => 'El tipo de descuento general debe ser porcentaje o fijo.',
                'descuento_general_valor.min' => 'El descuento general no puede ser negativo.',
            ]);

            $validator->after(function ($v) use ($request) {
                foreach ($request->input('detalles', []) as $i => $detalle) {
                    $tipo = $detalle['descuento_tipo'] ?? null;
                    $valor = isset($detalle['descuento_valor']) ? (float) $detalle['descuento_valor'] : 0;
                    if ($tipo === 'porcentaje' && $valor > 100) {
                        $v->errors()->add("detalles.$i.descuento_valor", 'El descuento porcentual por línea no puede ser mayor a 100%.');
                    }
                    if ($tipo === 'fijo' && $valor > ((float) $detalle['precio_unitario'] * (float) $detalle['cantidad'])) {
                        $v->errors()->add("detalles.$i.descuento_valor", 'El descuento fijo no puede superar el subtotal de la línea.');
                    }

                    // El precio debe ser uno de los precios de lista del producto (Precio 1, 2 o 3):
                    // el formulario no permite digitarlo, así que otro valor es una petición alterada.
                    $producto = Producto::find($detalle['producto_id'] ?? null);
                    if ($producto && isset($detalle['precio_unitario']) && is_numeric($detalle['precio_unitario'])) {
                        $precios = array_filter(
                            [$producto->precio_venta1, $producto->precio_venta2, $producto->precio_venta3],
                            fn ($p) => $p !== null
                        );
                        $coincide = collect($precios)->contains(fn ($p) => abs((float) $p - (float) $detalle['precio_unitario']) < 0.005);
                        if (! $coincide) {
                            $v->errors()->add("detalles.$i.precio_unitario", "El precio de {$producto->nombre} no corresponde a ninguno de sus precios de venta.");
                        }
                    }
                }

                $genTipo = $request->input('descuento_general_tipo');
                $genValor = $request->filled('descuento_general_valor') ? (float) $request->input('descuento_general_valor') : 0;
                if ($genTipo === 'porcentaje' && $genValor > 100) {
                    $v->errors()->add('descuento_general_valor', 'El descuento porcentual general no puede ser mayor a 100%.');
                }
            });

            $validated = $validator->validate();
            $validated['detalles'] = $request->input('detalles', $validated['detalles'] ?? []);

            // Calcular total, base gravable e IVA (incluido) server-side.
            // El precio de venta ya incluye el IVA (tarifa de config kairos.iva_tarifa). Los
            // descuentos (por línea y general) se aplican sobre el total con IVA ANTES de desglosar;
            // por línea iva = base × tarifa y la diferencia de centavos va a "redondeo" (App\Support\Iva).
            $genTipo = $request->input('descuento_general_tipo');
            $genValor = $request->filled('descuento_general_valor') ? (float) $request->input('descuento_general_valor') : null;
            $desglose = Factura::desglosarFactura($validated['detalles'], $genTipo, $genValor);
            $subtotal = $desglose['base'];
            $iva = $desglose['iva'];
            $total = $desglose['total'];

            $modalidad = is_array($request->input('modalidad_pago'))
                ? $request->input('modalidad_pago')[0]
                : $request->input('modalidad_pago');
            $esContado = $modalidad === 'contado';

            $factura = Factura::create([
                // Consecutivo propio dentro de esta transacción: si algo falla, el número no se pierde.
                'numero' => Factura::siguienteNumero(),
                'cliente_id' => $request->cliente_id,
                'vendedor_id' => $request->vendedor_id,
                'fecha' => $request->fecha,
                'subtotal' => $subtotal,
                'iva' => $iva,
                'iva_tarifa' => $desglose['tarifa'],
                'redondeo' => $desglose['redondeo'],
                'total' => $total,
                'descuento_general_tipo' => $genTipo,
                'descuento_general_valor' => $genValor,
                'estado' => $esContado ? 1 : 0,
                'registrado_por' => auth()->id(),
                'observaciones' => $request->observaciones,
            ]);

            // Bloquea los productos (en orden de id) hasta el commit: dos ventas simultáneas
            // no pueden leer el mismo stock y dejarlo negativo. Si un producto se repite en
            // varias líneas se usa la misma instancia, así cada línea ve el stock ya descontado.
            $productos = Producto::whereIn('id', collect($validated['detalles'])->pluck('producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($validated['detalles'] as $i => $detalle) {
                $producto = $productos->get($detalle['producto_id']);

                if ($producto->estado == 0) {
                    throw new ReglaNegocioException("El producto: {$producto->nombre} está inactivo.");
                }

                if ($producto->stockActual < $detalle['cantidad']) {
                    throw new ReglaNegocioException("No hay suficiente stock para: {$producto->nombre}");
                }

                $lineaDesglose = $desglose['lineas'][$i];

                $factura->detallesFactura()->create([
                    'producto_id' => $detalle['producto_id'],
                    'cantidad_producto' => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                    // Total de la línea = base + IVA; el ajuste al peso queda en la cabecera.
                    'subtotal' => $lineaDesglose['total_linea'],
                    'descuento_tipo' => $detalle['descuento_tipo'] ?? null,
                    'descuento_valor' => $detalle['descuento_valor'] ?? null,
                    'base_gravable' => $lineaDesglose['base'],
                    'iva_linea' => $lineaDesglose['iva'],
                ]);

                $stockAntes = $producto->stockActual;
                $producto->stockActual -= $detalle['cantidad'];
                $producto->save();

                MovimientoStock::create([
                    'producto_id' => $producto->id,
                    'tipo' => 'salida',
                    'cantidad' => $detalle['cantidad'],
                    'stock_antes' => $stockAntes,
                    'stock_despues' => $producto->stockActual,
                    'referencia_tipo' => 'factura',
                    'referencia_id' => $factura->id,
                    'registrado_por' => auth()->id(),
                ]);
            }

            $cartera = CarteraCliente::create([
                'factura_id' => $factura->id,
                'monto_total' => $total,
                'saldo_pendiente' => $esContado ? 0 : $total,
                'estado' => $esContado ? false : true,
                'fecha_vencimiento' => $esContado
                    ? \Carbon\Carbon::parse($request->fecha)
                    : \Carbon\Carbon::parse($request->fecha)->addDays(30),
            ]);

            // Mantiene estado y saldo sincronizados desde el primer momento.
            $cartera->recalcular();

            DB::commit();

            return redirect()->route('facturas.index')
                ->with('success', 'Factura '.$factura->numero_formateado.' creada. Total (IVA incluido): $'.number_format($total, 0, ',', '.').' | Base gravable: $'.number_format($subtotal, 0, ',', '.').' + IVA ('.Iva::etiqueta($desglose['tarifa']).'): $'.number_format($iva, 0, ',', '.'));

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();

            return redirect()->back()->withErrors($e->validator)->withInput();

        } catch (ReglaNegocioException $e) {
            DB::rollBack();

            return redirect()->back()->with('error', $e->getMessage())->withInput();

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al crear factura', ['exception' => $e]);

            return redirect()->back()
                ->with('error', 'No se pudo crear la factura. Intente de nuevo o contacte al administrador.')
                ->withInput();
        }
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
