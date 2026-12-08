<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\CarteraProveedor;
use App\Models\Compra;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Proveedor;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Registro de compras: desglose de IVA, entrada de stock con su kardex, último precio
 * de compra y cartera del proveedor, todo en una sola transacción.
 */
class CompraService
{
    /**
     * @param  array{proveedor_id: int, fecha_compra: string, contado: bool, detalles: array,
     *     descuento_general_tipo: ?string, descuento_general_valor: ?float}  $datos
     *
     * @throws ReglaNegocioException si un producto ya no existe o quedó inactivo
     */
    public function crear(array $datos, ?int $usuarioId): Compra
    {
        return DB::transaction(function () use ($datos, $usuarioId) {
            $detalles = array_values($datos['detalles']);
            $contado = $datos['contado'];

            // Desglose IVA INCLUIDO: precio_compra ya trae el IVA (como en Facturación).
            $procesado = Compra::desglosarCompra($detalles, $datos['descuento_general_tipo'], $datos['descuento_general_valor']);
            $total = $procesado['total'];

            $compra = Compra::create([
                'proveedor_id' => $datos['proveedor_id'],
                'fecha_compra' => $datos['fecha_compra'],
                'total_compra' => $total,
                'descuento_general_tipo' => $datos['descuento_general_tipo'],
                'descuento_general_valor' => $datos['descuento_general_valor'],
                'subtotal_base' => $procesado['base'],
                'iva_total' => $procesado['iva'],
                'redondeo' => $procesado['redondeo'],
                'estado' => $contado ? 1 : 0,
                'registrado_por' => $usuarioId,
            ]);

            // Bloquea los productos (en orden de id) hasta el commit para que una venta o
            // compra simultánea no pise el stock que se está sumando.
            $productos = Producto::whereIn('id', collect($detalles)->pluck('producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($procesado['lineas'] as $i => $linea) {
                $detalle = $detalles[$i];
                $producto = $productos->get($detalle['producto_id']);

                if (! $producto) {
                    throw new ReglaNegocioException('Uno de los productos de la compra ya no existe.');
                }

                if ((int) $producto->estado === 0) {
                    throw new ReglaNegocioException("El producto {$producto->nombre} está inactivo.");
                }

                $compra->detallesCompra()->create([
                    'producto_id' => $detalle['producto_id'],
                    'cantidad' => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                    'subtotal' => $linea['bruto'],
                    'descuento_tipo' => $detalle['descuento_tipo'] ?? null,
                    'descuento_valor' => isset($detalle['descuento_valor']) && $detalle['descuento_valor'] !== ''
                        ? $detalle['descuento_valor']
                        : null,
                    'iva_tasa' => $linea['tasa'],
                    'base_gravable' => $linea['base'],
                    'iva_linea' => $linea['iva'],
                ]);

                $stockAntes = $producto->stockActual;
                $producto->stockActual += $detalle['cantidad'];
                $producto->precio_compra = $detalle['precio_unitario'];
                $producto->save();

                MovimientoStock::create([
                    'producto_id' => $producto->id,
                    'tipo' => 'entrada',
                    'cantidad' => $detalle['cantidad'],
                    'stock_antes' => $stockAntes,
                    'stock_despues' => $producto->stockActual,
                    'referencia_tipo' => 'compra',
                    'referencia_id' => $compra->id,
                    'registrado_por' => $usuarioId,
                ]);
            }

            // A crédito queda pendiente (saldo = total) y vence según el plazo del proveedor;
            // de contado, saldo 0 sin registrar pago.
            $fecha = Carbon::parse($datos['fecha_compra']);
            $plazo = Proveedor::whereKey($datos['proveedor_id'])->value('plazo_credito_dias') ?? Proveedor::PLAZO_CREDITO_DEFECTO;
            $cartera = CarteraProveedor::create([
                'compra_id' => $compra->id,
                'monto_total' => $total,
                'saldo_pendiente' => $contado ? 0 : $total,
                'estado' => ! $contado,
                'fecha_vencimiento' => $contado ? $fecha : $fecha->copy()->addDays((int) $plazo),
            ]);

            $cartera->recalcular();

            return $compra;
        });
    }
}
