<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FiltraCartera;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarteraCliente extends Model
{
    use Auditable, FiltraCartera, HasFactory;

    public const RELACION_DOCUMENTO = 'factura';

    public const RELACION_TERCERO = 'cliente';

    protected $table = 'cartera_clientes';

    protected $fillable = [
        'factura_id',
        'monto_total',
        'saldo_pendiente',
        'fecha_vencimiento',
        'estado',
        'anulada',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'monto_total' => 'decimal:2',
        'saldo_pendiente' => 'decimal:2',
        'anulada' => 'boolean',
    ];

    public function factura()
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }

    public function abonos()
    {
        return $this->morphMany(Abono::class, 'carterable')
            ->where('anulado', false)
            ->orderBy('fecha_pago', 'desc')
            ->orderBy('created_at', 'desc');
    }

    public function abonosHistorial()
    {
        return $this->morphMany(Abono::class, 'carterable')
            ->orderBy('fecha_pago', 'desc')
            ->orderBy('created_at', 'desc');
    }

    public function totalAbonado()
    {
        return $this->abonos()->sum('monto');
    }

    public function tieneAbonosActivos(): bool
    {
        return $this->abonos()->exists();
    }

    public function porcentajePagado()
    {
        if ($this->monto_total <= 0) {
            return 0;
        }

        // Una anulada no se pagó: su avance es solo lo abonado antes de anularla.
        if ($this->anulada) {
            return round(($this->totalAbonado() / $this->monto_total) * 100, 1);
        }

        // Se mide por saldo y no por abonos: una venta de contado nace pagada sin ningún abono.
        return round((($this->monto_total - $this->saldo_pendiente) / $this->monto_total) * 100, 1);
    }

    /**
     * Cierra la cartera de una factura anulada: sin saldo y fuera de cobro.
     * Igual que CarteraProveedor::anular.
     */
    public function anular()
    {
        $this->anulada = true;
        $this->saldo_pendiente = 0;
        $this->estado = false;
        $this->save();

        if ($this->factura) {
            $this->factura->estado = 0;
            $this->factura->save();
        }
    }

    public function estadoTexto()
    {
        if ($this->anulada) {
            return 'Anulada';
        }

        if ($this->saldo_pendiente <= 0) {
            return 'Pagado';
        }

        if ($this->saldo_pendiente >= $this->monto_total) {
            return 'Pendiente';
        }

        return 'Parcial';
    }

    /**
     * Sincroniza el estado de la cartera (y el de la factura) a partir de
     * saldo_pendiente, que es la fuente de verdad. No recalcula saldo desde
     * los abonos porque las operaciones de contado no generan abonos.
     */
    public function recalcular()
    {
        // Anulada: saldo 0 sin haberse pagado. No debe marcar la factura como pagada.
        if ($this->anulada) {
            return $this->estadoTexto();
        }

        // estado (boolean): true = pendiente/parcial, false = pagado
        $this->estado = $this->saldo_pendiente > 0 ? true : false;
        $this->save();

        if ($this->factura) {
            $this->factura->estado = $this->saldo_pendiente <= 0 ? 1 : 0;
            $this->factura->save();
        }

        return $this->estadoTexto();
    }

    public function estaVencido()
    {
        if (! $this->fecha_vencimiento) {
            return false;
        }

        return now()->greaterThan($this->fecha_vencimiento) && $this->saldo_pendiente > 0;
    }
}
