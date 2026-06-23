<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Abono extends Model {
    use HasFactory;

    protected $fillable = [
        'carterable_type',
        'carterable_id',
        'monto',
        'metodo_pago',
        'observacion',
        'registrado_por',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
    ];

    public function carterable() {
        return $this->morphTo();
    }

    public function registrador() {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
