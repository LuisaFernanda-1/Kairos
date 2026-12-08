<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Dinero;
use App\Support\Iva;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    use Auditable, HasFactory;

    /**
     * Desglose de IVA INCLUIDO para una sola línea de compra.
     * El precio_compra que registra el proveedor YA incluye el IVA, igual que en
     * Facturación. Se aplica primero el descuento de línea (opcional, porcentaje o
     * fijo) sobre el bruto (con IVA incluido) y de ahí se extraen base gravable e
     * IVA con App\Support\Iva (iva = base × tasa; base + iva + redondeo = total).
     *
     * @param  float|null  $tasa  fracción (0.19); por defecto la tarifa de la configuración
     * @return array{bruto: float, descuento: float, total: float, base: float, iva: float, redondeo: float, tasa: float}
     */
    public static function desglosarLinea(
        float $precio,
        float $cantidad,
        ?string $tipo = null,
        ?float $valor = null,
        ?float $tasa = null
    ): array {
        $tasa ??= Iva::porcentaje() / 100;
        $bruto = round($precio * $cantidad, 2);

        $descuento = 0.0;
        if ($tipo === 'porcentaje') {
            $descuento = round($bruto * $valor / 100, 2);
        } elseif ($tipo === 'fijo') {
            $descuento = round($valor, 2);
        }
        $descuento = max(0.0, $descuento);

        $total = round(max(0.0, $bruto - $descuento), 2);

        return [
            'bruto' => $bruto,
            'descuento' => $descuento,
            'total' => $total,
            'tasa' => $tasa,
        ] + Iva::desglosar($total, round($tasa * 100, 4));
    }

    /**
     * Desglose de IVA INCLUIDO para una compra completa.
     * Suma los totales de las líneas ya con descuento de línea aplicado (con IVA
     * incluido), aplica el descuento general (opcional) de forma PROPORCIONAL
     * sobre ese total agregado, y recalcula base gravable e IVA de cada línea
     * sobre su total ya con descuento general.
     *
     * @param  array<int, array{precio_unitario: float, cantidad: float, descuento_tipo?: string|null, descuento_valor?: float|null, iva_tasa?: float|null}>  $lineas
     * @return array{lineas: array, subtotalBruto: float, descuentoGeneral: float, total: float, base: float, iva: float, redondeo: float}
     */
    public static function desglosarCompra(array $lineas, ?string $genTipo = null, ?float $genValor = null): array
    {
        $desglosadas = [];
        $subtotalBruto = 0.0;

        foreach ($lineas as $linea) {
            $d = self::desglosarLinea(
                (float) $linea['precio_unitario'],
                (float) $linea['cantidad'],
                isset($linea['descuento_tipo']) && $linea['descuento_tipo'] !== '' ? $linea['descuento_tipo'] : null,
                isset($linea['descuento_valor']) && $linea['descuento_valor'] !== '' ? (float) $linea['descuento_valor'] : null,
                isset($linea['iva_tasa']) && $linea['iva_tasa'] !== '' ? (float) $linea['iva_tasa'] : null,
            );
            $subtotalBruto += $d['total'];
            $desglosadas[] = $d;
        }

        $subtotalBruto = round($subtotalBruto, 2);

        $descuentoGeneral = 0.0;
        if ($genTipo === 'porcentaje') {
            $descuentoGeneral = round($subtotalBruto * $genValor / 100, 2);
        } elseif ($genTipo === 'fijo') {
            $descuentoGeneral = round($genValor, 2);
        }
        $descuentoGeneral = max(0.0, min($descuentoGeneral, $subtotalBruto));

        // Reparto en centavos: suma exacta y ninguna línea recibe más descuento que su valor.
        $descuentos = Dinero::repartirProporcional($descuentoGeneral, array_column($desglosadas, 'total'));
        $base = 0.0;
        $iva = 0.0;

        foreach ($desglosadas as $i => &$linea) {
            $linea['total'] = round($linea['total'] - $descuentos[$i], 2);
            $linea = array_merge($linea, Iva::desglosar($linea['total'], round($linea['tasa'] * 100, 4)));

            $base = round($base + $linea['base'], 2);
            $iva = round($iva + $linea['iva'], 2);
        }
        unset($linea);

        $total = round($subtotalBruto - $descuentoGeneral, 2);

        return [
            'lineas' => $desglosadas,
            'subtotalBruto' => $subtotalBruto,
            'descuentoGeneral' => $descuentoGeneral,
            'total' => $total,
            'base' => $base,
            'iva' => $iva,
            // Ajuste al peso: lo que falta (o sobra) para pagar exactamente el total acordado.
            'redondeo' => round($total - $base - $iva, 2),
        ];
    }

    protected $fillable = [
        'proveedor_id',
        'fecha_compra',
        'total_compra',
        'descuento_general_tipo',
        'descuento_general_valor',
        'subtotal_base',
        'iva_total',
        'redondeo',
        'estado',
        'anulada',
        'fecha_anulacion',
        'motivo_anulacion',
        'registrado_por',
    ];

    protected $casts = [
        'anulada' => 'boolean',
        'fecha_anulacion' => 'datetime',
        'redondeo' => 'decimal:2',
    ];

    /**
     * Número de compra para mostrar en pantalla: #0016 (mismo formato que las facturas).
     */
    public static function formatearNumero(?int $id): string
    {
        return '#'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public function getNumeroFormateadoAttribute(): string
    {
        return static::formatearNumero($this->id);
    }

    /**
     * Misma regla que CompraController::destroy: no anulada, sin movimientos de stock
     * y sin ningún abono (activo o anulado) en su cartera.
     */
    public function puedeEliminarse(): bool
    {
        if ($this->anulada || $this->hasMovimientosStock()) {
            return false;
        }

        return ! ($this->carteraProveedor && $this->carteraProveedor->abonosHistorial()->exists());
    }

    /** Misma regla que CompraController::anular: no anulada y sin abonos activos en su cartera. */
    public function puedeAnularse(): bool
    {
        if ($this->anulada) {
            return false;
        }

        return ! ($this->carteraProveedor && $this->carteraProveedor->tieneAbonosActivos());
    }

    /** Estados del filtro del listado (valor del filtro => texto). Mismos que en facturas. */
    public const ESTADOS_LISTADO = [
        'pagada' => 'Pagado',
        'parcial' => 'Parcial',
        'pendiente' => 'Pendiente',
        'anulada' => 'Anulada',
    ];

    /** Estado que muestra el listado. scopeFiltrarListado() aplica esta misma regla en SQL. */
    public function estadoListado(): string
    {
        if ($this->anulada) {
            return 'Anulada';
        }

        return $this->carteraProveedor ? $this->carteraProveedor->estadoTexto() : 'Pagado';
    }

    /**
     * Filtros del listado de compras: desde, hasta (Y-m-d), estado (clave de ESTADOS_LISTADO)
     * y q (proveedor, NIT o número). Los usan la pantalla y las exportaciones.
     */
    public function scopeFiltrarListado($query, array $filtros)
    {
        if (! empty($filtros['desde'])) {
            $query->whereDate('fecha_compra', '>=', $filtros['desde']);
        }

        if (! empty($filtros['hasta'])) {
            $query->whereDate('fecha_compra', '<=', $filtros['hasta']);
        }

        $noAnulada = function ($q) {
            $q->where('anulada', false)
                ->whereDoesntHave('carteraProveedor', fn ($c) => $c->where('anulada', true));
        };

        switch ($filtros['estado'] ?? null) {
            case 'anulada':
                $query->where(fn ($q) => $q->where('anulada', true)
                    ->orWhereHas('carteraProveedor', fn ($c) => $c->where('anulada', true)));
                break;
            case 'pagada':
                $query->where($noAnulada)->where(fn ($q) => $q->whereDoesntHave('carteraProveedor')
                    ->orWhereHas('carteraProveedor', fn ($c) => $c->where('saldo_pendiente', '<=', 0)));
                break;
            case 'pendiente':
                $query->where($noAnulada)->whereHas('carteraProveedor', fn ($c) => $c
                    ->where('saldo_pendiente', '>', 0)->whereColumn('saldo_pendiente', '>=', 'monto_total'));
                break;
            case 'parcial':
                $query->where($noAnulada)->whereHas('carteraProveedor', fn ($c) => $c
                    ->where('saldo_pendiente', '>', 0)->whereColumn('saldo_pendiente', '<', 'monto_total'));
                break;
        }

        $texto = trim((string) ($filtros['q'] ?? ''));
        if ($texto !== '') {
            $query->where(function ($q) use ($texto) {
                $q->whereHas('proveedor', fn ($p) => $p->where('nombre', 'like', '%'.$texto.'%')
                    ->orWhere('nit', 'like', '%'.$texto.'%'));

                if (preg_match('/^#?\s*(\d+)$/', $texto, $m)) {
                    $q->orWhere('id', (int) $m[1]);
                }
            });
        }

        return $query;
    }

    /** Indicadores del listado calculados en la base de datos (de todas las compras). */
    public static function indicadores(): array
    {
        return [
            'total' => static::count(),
            'pagadas' => static::filtrarListado(['estado' => 'pagada'])->count(),
            'pendientes' => static::filtrarListado(['estado' => 'pendiente'])->count()
                + static::filtrarListado(['estado' => 'parcial'])->count(),
            'monto' => (float) static::where('anulada', false)->sum('total_compra'),
        ];
    }

    // Relación con proveedor
    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    // Relación con usuario (registrado_por)
    public function usuario()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function detallesCompra()
    {
        return $this->hasMany(DetalleCompra::class, 'compra_id');
    }

    public function carteraProveedor()
    {
        return $this->hasOne(CarteraProveedor::class, 'compra_id');
    }

    public function movimientosStock()
    {
        return $this->morphMany(MovimientoStock::class, 'referencia', 'referencia_tipo', 'referencia_id');
    }

    public function hasMovimientosStock(): bool
    {
        return MovimientoStock::where('referencia_tipo', 'compra')
            ->where('referencia_id', $this->id)
            ->exists();
    }
}
