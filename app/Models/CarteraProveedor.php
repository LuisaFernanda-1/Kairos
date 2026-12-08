<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\FiltraCartera;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarteraProveedor extends Model
{
    use Auditable, FiltraCartera, HasFactory;

    public const RELACION_DOCUMENTO = 'compra';

    public const RELACION_TERCERO = 'proveedor';

    protected $table = 'cartera_proveedores';

    protected $fillable = [
        'compra_id',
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

    public function compra()
    {
        return $this->belongsTo(Compra::class, 'compra_id');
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

    public function anular()
    {
        $this->anulada = true;
        $this->saldo_pendiente = 0;
        $this->estado = false;
        $this->save();

        if ($this->compra) {
            $this->compra->estado = 0;
            $this->compra->save();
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
     * Sincroniza el estado de la cartera (y el de la compra) a partir de
     * saldo_pendiente, que es la fuente de verdad. No recalcula saldo desde
     * los abonos porque las operaciones de contado no generan abonos.
     */
    /**
     * Deriva el estado del saldo y guarda. estado (boolean): true = pendiente/parcial
     * (saldo > 0), false = pagada (saldo <= 0).
     */
    public function recalcularEstado(): static
    {
        $this->estado = $this->saldo_pendiente > 0;
        $this->save();

        return $this;
    }

    public function recalcular()
    {
        // Anulada: saldo 0 sin haberse pagado. No debe marcar la compra como pagada.
        if ($this->anulada) {
            return $this->estadoTexto();
        }

        $this->recalcularEstado();

        if ($this->compra) {
            $this->compra->estado = $this->saldo_pendiente <= 0 ? 1 : 0;
            $this->compra->save();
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
