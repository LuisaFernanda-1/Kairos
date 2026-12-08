<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\CarteraCliente;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Registro de facturas de venta: consecutivo, desglose de IVA, salida de stock con
 * su kardex y cartera del cliente, todo en una sola transacción.
 */
class FacturaService
{
    /**
     * @param  array{cliente_id: int, vendedor_id: ?int, fecha: string, observaciones: ?string,
     *     detalles: array, descuento_general_tipo: ?string, descuento_general_valor: ?float, contado: bool}  $datos
     *
     * @throws ReglaNegocioException si un producto está inactivo o no alcanza el stock
     */
    public function crear(array $datos, ?int $usuarioId): Factura
    {
        return DB::transaction(function () use ($datos, $usuarioId) {
            $detalles = array_values($datos['detalles']);
            $contado = $datos['contado'];

            // Total, base gravable e IVA (incluido) calculados en el servidor. El precio de venta
            // ya incluye el IVA; los descuentos se aplican sobre el total con IVA antes de desglosar.
            $desglose = Factura::desglosarFactura($detalles, $datos['descuento_general_tipo'], $datos['descuento_general_valor']);
            $total = $desglose['total'];

            $factura = Factura::create([
                // Consecutivo propio dentro de esta transacción: si algo falla, el número no se pierde.
                'numero' => Factura::siguienteNumero(),
                'cliente_id' => $datos['cliente_id'],
                'vendedor_id' => $datos['vendedor_id'],
                'fecha' => $datos['fecha'],
                'subtotal' => $desglose['base'],
                'iva' => $desglose['iva'],
                'iva_tarifa' => $desglose['tarifa'],
                'redondeo' => $desglose['redondeo'],
                'total' => $total,
                'descuento_general_tipo' => $datos['descuento_general_tipo'],
                'descuento_general_valor' => $datos['descuento_general_valor'],
                'estado' => $contado ? 1 : 0,
                'registrado_por' => $usuarioId,
                'observaciones' => $datos['observaciones'],
            ]);

            // Bloquea los productos (en orden de id) hasta el commit: dos ventas simultáneas
            // no pueden leer el mismo stock y dejarlo negativo. Si un producto se repite en
            // varias líneas se usa la misma instancia, así cada línea ve el stock ya descontado.
            $productos = Producto::whereIn('id', collect($detalles)->pluck('producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($detalles as $i => $detalle) {
                $producto = $productos->get($detalle['producto_id']);

                if (! $producto) {
                    throw new ReglaNegocioException('Uno de los productos de la factura ya no existe.');
                }

                if ((int) $producto->estado === 0) {
                    throw new ReglaNegocioException("El producto: {$producto->nombre} está inactivo.");
                }

                if ($producto->stockActual < $detalle['cantidad']) {
                    throw new ReglaNegocioException("No hay suficiente stock para: {$producto->nombre}");
                }

                $linea = $desglose['lineas'][$i];

                $factura->detallesFactura()->create([
                    'producto_id' => $detalle['producto_id'],
                    'cantidad_producto' => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                    // Total de la línea = base + IVA; el ajuste al peso queda en la cabecera.
                    'subtotal' => $linea['total_linea'],
                    'descuento_tipo' => $detalle['descuento_tipo'] ?? null,
                    'descuento_valor' => $detalle['descuento_valor'] ?? null,
                    'base_gravable' => $linea['base'],
                    'iva_linea' => $linea['iva'],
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
                    'registrado_por' => $usuarioId,
                ]);
            }

            $fecha = Carbon::parse($datos['fecha']);
            $plazo = Cliente::whereKey($datos['cliente_id'])->value('plazo_credito_dias') ?? Cliente::PLAZO_CREDITO_DEFECTO;

            $cartera = CarteraCliente::create([
                'factura_id' => $factura->id,
                'monto_total' => $total,
                'saldo_pendiente' => $contado ? 0 : $total,
                'estado' => ! $contado,
                // A crédito vence según el plazo del cliente; de contado, el mismo día.
                'fecha_vencimiento' => $contado ? $fecha : $fecha->copy()->addDays((int) $plazo),
            ]);

            // Mantiene estado y saldo sincronizados desde el primer momento.
            $cartera->recalcular();

            return $factura;
        });
    }
}
