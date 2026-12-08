<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Dinero;
use App\Support\Iva;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Factura extends Model
{
    use Auditable, HasFactory;

    protected $table = 'facturas';

    protected $primaryKey = 'id';

    protected $fillable = [
        'numero', // lo asigna FacturaController::store con siguienteNumero(); update no lo acepta
        'cliente_id',
        'vendedor_id',
        'fecha',
        'subtotal',
        'iva',
        'iva_tarifa',
        'redondeo',
        'total',
        'estado',
        'descuento_general_tipo',
        'descuento_general_valor',
        'registrado_por',
        'observaciones',
    ];

    protected $casts = [
        'fecha' => 'datetime',
        'subtotal' => 'decimal:2',
        'iva' => 'decimal:2',
        'iva_tarifa' => 'decimal:2',
        'redondeo' => 'decimal:2',
        'total' => 'decimal:2',
        'estado' => 'boolean',
        // anulada, fecha_anulacion, motivo_anulacion y anulada_por no son asignables
        // en masa: solo los escribe FacturaController::anular.
        'anulada' => 'boolean',
        'fecha_anulacion' => 'datetime',
    ];

    /**
     * Tarifa con la que se calcularon las facturas anteriores al consecutivo de tarifa
     * (columna iva_tarifa vacía). Solo para leerlas; las nuevas usan Iva::porcentaje().
     */
    public const TARIFA_FACTURAS_ANTIGUAS = 19.0;

    /**
     * Desglose de IVA incluido para una sola línea.
     * Total bruto = precio × cantidad (el precio ya incluye el IVA).
     * Si hay descuento de línea (opcional, porcentaje o fijo) se aplica sobre el
     * total bruto ANTES de desglosar, de modo que el descuento reduce el monto
     * con IVA incluido y de ahí se calculan base gravable e IVA (ver App\Support\Iva).
     *
     * total = lo que paga el cliente por la línea; base + iva + redondeo = total.
     *
     * @return array{total: float, base: float, iva: float, redondeo: float, total_linea: float, descuento: float}
     */
    public static function desglosarLinea(float $precio, float $cantidad, ?string $tipo = null, ?float $valor = null, ?float $porcentaje = null): array
    {
        $bruto = round($precio * $cantidad, 2);

        $descuento = 0.0;
        if ($tipo === 'porcentaje' && $valor > 0) {
            $descuento = round($bruto * $valor / 100, 2);
        } elseif ($tipo === 'fijo' && $valor > 0) {
            $descuento = round($valor, 2);
        }

        $total = round($bruto - $descuento, 2);

        return ['total' => $total, 'descuento' => $descuento] + self::separarIva($total, $porcentaje ?? Iva::porcentaje());
    }

    /** Tarifa con la que se emitió esta factura (no cambia aunque cambie la configuración). */
    public function tarifaIva(): float
    {
        return $this->iva_tarifa !== null ? (float) $this->iva_tarifa : self::TARIFA_FACTURAS_ANTIGUAS;
    }

    /** base, iva, redondeo y total_linea (= base + iva, el total de la línea ante la DIAN). */
    private static function separarIva(float $total, float $porcentaje): array
    {
        $d = Iva::desglosar($total, $porcentaje);

        return $d + ['total_linea' => round($d['base'] + $d['iva'], 2)];
    }

    /**
     * Desglose de IVA incluido para una factura entera a partir de sus líneas.
     * Primero se aplica el descuento de cada línea y se agregan los totales con
     * IVA incluido. Después se aplica el descuento general (opcional, porcentaje
     * o fijo) de forma PROPORCIONAL repartido por línea en centavos enteros (mismo
     * algoritmo que Compra::desglosarCompra, ver Dinero::repartirProporcional), y se
     * calculan la base gravable y el IVA de CADA línea sobre su total ya con
     * descuento general. Así la suma de base_gravable/iva_linea por línea
     * coincide EXACTAMENTE con el subtotal/iva finales de la factura, y
     * subtotal + iva + redondeo = total.
     *
     * @return array{lineas: array, subtotal: float, iva: float, redondeo: float, total: float, base: float, totalBruto: float, descuentoGeneral: float, tarifa: float}
     */
    public static function desglosarFactura(array $lineas, ?string $genTipo = null, ?float $genValor = null, ?float $porcentaje = null): array
    {
        $porcentaje ??= Iva::porcentaje();
        $lineasDesglosadas = [];
        $totalBruto = 0.0;

        foreach ($lineas as $linea) {
            $d = self::desglosarLinea(
                (float) $linea['precio_unitario'],
                (float) $linea['cantidad'],
                isset($linea['descuento_tipo']) && $linea['descuento_tipo'] !== '' ? $linea['descuento_tipo'] : null,
                isset($linea['descuento_valor']) && $linea['descuento_valor'] !== '' ? (float) $linea['descuento_valor'] : null,
                $porcentaje,
            );
            $totalBruto += $d['total'];
            $lineasDesglosadas[] = $d;
        }

        $totalBruto = round($totalBruto, 2);

        $descuentoGeneral = 0.0;
        if ($genTipo === 'porcentaje' && $genValor > 0) {
            $descuentoGeneral = round($totalBruto * $genValor / 100, 2);
        } elseif ($genTipo === 'fijo' && $genValor > 0) {
            $descuentoGeneral = round($genValor, 2);
        }
        $descuentoGeneral = max(0.0, min($descuentoGeneral, $totalBruto));

        // Reparto en centavos: suma exacta y ninguna línea recibe más descuento que su valor.
        $descuentos = Dinero::repartirProporcional($descuentoGeneral, array_column($lineasDesglosadas, 'total'));
        $base = 0.0;
        $iva = 0.0;

        foreach ($lineasDesglosadas as $i => &$linea) {
            $linea['total'] = round($linea['total'] - $descuentos[$i], 2);
            $linea = array_merge($linea, self::separarIva($linea['total'], $porcentaje));

            $base += $linea['base'];
            $iva += $linea['iva'];
        }
        unset($linea);

        $total = round($totalBruto - $descuentoGeneral, 2);
        $base = round($base, 2);
        $iva = round($iva, 2);

        return [
            'lineas' => $lineasDesglosadas,
            'subtotal' => $base,
            'iva' => $iva,
            // Ajuste al peso: lo que falta (o sobra) para que el cliente pague el precio anunciado.
            'redondeo' => round($total - $base - $iva, 2),
            'total' => $total,
            'base' => $base,
            'totalBruto' => $totalBruto,
            'descuentoGeneral' => $descuentoGeneral,
            'tarifa' => $porcentaje,
        ];
    }

    /**
     * Número de factura para mostrar en pantalla: #0016.
     * Estático para usarlo también cuando solo se tiene el id (kardex, cartera).
     */
    public static function formatearNumero(?int $id): string
    {
        return '#'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public function getNumeroFormateadoAttribute(): string
    {
        return static::formatearNumero($this->numero ?? $this->id);
    }

    /**
     * Toma el siguiente número de factura. Debe llamarse DENTRO de la transacción que
     * crea la factura: la fila del consecutivo queda bloqueada hasta el commit (dos
     * ventas simultáneas no obtienen el mismo número) y, si la transacción se revierte,
     * el número no se consume (no quedan huecos).
     */
    public static function siguienteNumero(): int
    {
        $ultimo = DB::table('consecutivos')->where('clave', 'factura')->lockForUpdate()->value('ultimo');

        if ($ultimo === null) {
            // Base sin el registro del consecutivo: parte del mayor número existente.
            $ultimo = (int) static::max('numero');
            DB::table('consecutivos')->insert(['clave' => 'factura', 'ultimo' => $ultimo, 'created_at' => now(), 'updated_at' => now()]);
        }

        $siguiente = (int) $ultimo + 1;
        DB::table('consecutivos')->where('clave', 'factura')->update(['ultimo' => $siguiente, 'updated_at' => now()]);

        return $siguiente;
    }

    /**
     * Misma regla que FacturaController::anular: no está anulada y su cartera no
     * tiene abonos activos (los pagos se anulan primero desde Cartera de Clientes).
     */
    public function puedeAnularse(): bool
    {
        if ($this->anulada) {
            return false;
        }

        return ! ($this->carteraCliente && $this->carteraCliente->tieneAbonosActivos());
    }

    /** Estados del filtro del listado (valor del filtro => texto). */
    public const ESTADOS_LISTADO = [
        'pagada' => 'Pagado',
        'parcial' => 'Parcial',
        'pendiente' => 'Pendiente',
        'anulada' => 'Anulada',
    ];

    /**
     * Estado que muestra el listado: Anulada, Pagado, Parcial o Pendiente.
     * scopeFiltrarListado() aplica exactamente esta regla en SQL.
     */
    public function estadoListado(): string
    {
        if ($this->anulada) {
            return 'Anulada';
        }

        // Sin cartera no hay saldo que cobrar (facturas antiguas de contado).
        return $this->carteraCliente ? $this->carteraCliente->estadoTexto() : 'Pagado';
    }

    /**
     * Lo que se ha pagado de la factura: monto de la cartera menos su saldo, así una venta
     * de contado (que nace pagada, sin abonos) cuenta como pagada. En una anulada solo
     * cuenta lo abonado antes de anularla.
     */
    public function montoAbonado(): float
    {
        $cartera = $this->carteraCliente;

        if (! $cartera) {
            return $this->anulada ? 0.0 : (float) $this->total;
        }

        if ($this->anulada || $cartera->anulada) {
            return (float) $cartera->totalAbonado();
        }

        return max(0.0, round((float) $cartera->monto_total - (float) $cartera->saldo_pendiente, 2));
    }

    public function saldoPendiente(): float
    {
        return (float) ($this->carteraCliente->saldo_pendiente ?? 0);
    }

    /**
     * Filtros del listado de facturas: desde, hasta (Y-m-d), estado (clave de ESTADOS_LISTADO)
     * y q (cliente, NIT o número). Los usan la pantalla y las exportaciones, para que nunca
     * den resultados distintos.
     */
    public function scopeFiltrarListado($query, array $filtros)
    {
        if (! empty($filtros['desde'])) {
            $query->whereDate('fecha', '>=', $filtros['desde']);
        }

        if (! empty($filtros['hasta'])) {
            $query->whereDate('fecha', '<=', $filtros['hasta']);
        }

        $noAnulada = function ($q) {
            $q->where('anulada', false)
                ->whereDoesntHave('carteraCliente', fn ($c) => $c->where('anulada', true));
        };

        switch ($filtros['estado'] ?? null) {
            case 'anulada':
                $query->where(fn ($q) => $q->where('anulada', true)
                    ->orWhereHas('carteraCliente', fn ($c) => $c->where('anulada', true)));
                break;
            case 'pagada':
                $query->where($noAnulada)->where(fn ($q) => $q->whereDoesntHave('carteraCliente')
                    ->orWhereHas('carteraCliente', fn ($c) => $c->where('saldo_pendiente', '<=', 0)));
                break;
            case 'pendiente':
                $query->where($noAnulada)->whereHas('carteraCliente', fn ($c) => $c
                    ->where('saldo_pendiente', '>', 0)->whereColumn('saldo_pendiente', '>=', 'monto_total'));
                break;
            case 'parcial':
                $query->where($noAnulada)->whereHas('carteraCliente', fn ($c) => $c
                    ->where('saldo_pendiente', '>', 0)->whereColumn('saldo_pendiente', '<', 'monto_total'));
                break;
        }

        $texto = trim((string) ($filtros['q'] ?? ''));
        if ($texto !== '') {
            $query->where(function ($q) use ($texto) {
                $q->whereHas('cliente', fn ($c) => $c->where('nombre', 'like', '%'.$texto.'%')
                    ->orWhere('nit', 'like', '%'.$texto.'%'));

                // "#0016", "0016" o "16": busca por número de factura.
                if (preg_match('/^#?\s*(\d+)$/', $texto, $m)) {
                    $numero = (int) $m[1];
                    $q->orWhere('numero', $numero)
                        ->orWhere(fn ($s) => $s->whereNull('numero')->where('id', $numero));
                }
            });
        }

        return $query;
    }

    /**
     * Indicadores del listado calculados en la base de datos (de todas las facturas, no
     * del filtro). Pagadas y pendientes usan la misma regla que el filtro de estado.
     */
    public static function indicadores(): array
    {
        return [
            'total' => static::count(),
            'pagadas' => static::filtrarListado(['estado' => 'pagada'])->count(),
            'pendientes' => static::filtrarListado(['estado' => 'pendiente'])->count()
                + static::filtrarListado(['estado' => 'parcial'])->count(),
            'monto' => (float) static::where('anulada', false)->sum('total'),
        ];
    }

    public function anuladaPor()
    {
        return $this->belongsTo(User::class, 'anulada_por');
    }

    public function calcularTotal()
    {
        $total = $this->detallesFactura->sum('subtotal');
        $base = $this->detallesFactura->sum('base_gravable');
        $iva = $this->detallesFactura->sum('iva_linea');
        $this->subtotal = round($base, 2);
        $this->iva = round($iva, 2);
        $this->total = round($total, 2);
        $this->save();
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function detallesFactura()
    {
        return $this->hasMany(DetalleFactura::class, 'factura_id');
    }

    public function carteraCliente()
    {
        return $this->hasOne(CarteraCliente::class, 'factura_id');
    }

    public function vendedor()
    {
        return $this->belongsTo(Vendedor::class, 'vendedor_id');
    }
}
