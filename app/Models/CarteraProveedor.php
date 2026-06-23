<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CarteraProveedor extends Model {
    use HasFactory;

    protected $table = 'cartera_proveedores';

    protected $fillable = [
        'compra_id',
        'monto_total',
        'saldo_pendiente',
        'fecha_vencimiento',
        'estado',
    ];

    protected $casts = [
        'fecha_vencimiento' => 'date',
        'monto_total'       => 'decimal:2',
        'saldo_pendiente'   => 'decimal:2',
    ];

    public function compra() {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function abonos() {
        return $this->morphMany(Abono::class, 'carterable')->orderBy('created_at', 'desc');
    }

    public function totalAbonado() {
        return $this->abonos()->sum('monto');
    }

    public function porcentajePagado() {
        if ($this->monto_total <= 0) return 0;
        return round(($this->totalAbonado() / $this->monto_total) * 100, 1);
    }

    public function estadoTexto() {
        if ($this->saldo_pendiente <= 0) return 'Pagado';
        if ($this->totalAbonado() > 0) return 'Parcial';
        return 'Pendiente';
    }

    public function estaVencido() {
        if (!$this->fecha_vencimiento) return false;
        return now()->greaterThan($this->fecha_vencimiento) && $this->saldo_pendiente > 0;
    }
}
