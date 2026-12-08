<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Abono extends Model
{
    use Auditable, HasFactory;

    /** Regla de validación de la fecha del pago en los formularios (el tope inferior se revisa con fechaPagoInvalida). */
    public const REGLA_FECHA_PAGO = 'nullable|date|before_or_equal:today';

    protected $fillable = [
        'carterable_type',
        'carterable_id',
        'monto',
        'fecha_pago',
        'metodo_pago',
        'observacion',
        'clave_envio',
        'registrado_por',
        'anulado',
        'anulado_por',
        'anulado_en',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha_pago' => 'date',
        'anulado' => 'boolean',
        'anulado_en' => 'datetime',
    ];

    /**
     * Cada formulario de pago envía una clave única (clave_envio). Si llega dos veces
     * (doble clic, reenvío, reintento de red) el segundo envío no crea otro abono.
     * Consultar dentro de la transacción, con la cartera ya bloqueada.
     */
    public static function claveYaUsada(?string $clave): bool
    {
        return $clave !== null && $clave !== '' && static::where('clave_envio', $clave)->exists();
    }

    /** Fecha del pago enviada por el formulario, o hoy si no se indicó. */
    public static function fechaPagoDe(?string $valor): Carbon
    {
        return $valor ? Carbon::parse($valor)->startOfDay() : today();
    }

    /**
     * Un pago no puede ser anterior a la factura o compra que paga (la fecha futura ya
     * la rechaza REGLA_FECHA_PAGO). Devuelve el mensaje de error o null si es válida.
     */
    public static function fechaPagoInvalida(Carbon $fechaPago, $fechaDocumento, string $documento): ?string
    {
        if (! $fechaDocumento) {
            return null;
        }

        $desde = Carbon::parse($fechaDocumento)->startOfDay();

        return $fechaPago->lt($desde)
            ? 'La fecha del pago no puede ser anterior a la fecha de la '.$documento.' ('.$desde->format('d/m/Y').').'
            : null;
    }

    /** Fecha que se muestra del pago; los abonos antiguos sin fecha_pago usan la de registro. */
    public function fechaPagoMostrada(): Carbon
    {
        return $this->fecha_pago ?? $this->created_at;
    }

    public function carterable()
    {
        return $this->morphTo();
    }

    public function registrador()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function anuladoPor()
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }
}
