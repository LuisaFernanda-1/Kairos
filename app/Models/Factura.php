<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    use HasFactory;

    const IVA_RATE = 0.19;

    protected $table = 'facturas';
    protected $primaryKey = 'id';

    protected $fillable = [
        'cliente_id',
        'vendedor_id',
        'fecha',
        'subtotal',
        'iva',
        'total',
        'estado',
        'registrado_por',
        'observaciones',
    ];

    protected $casts = [
        'fecha'    => 'datetime',
        'subtotal' => 'decimal:2',
        'iva'      => 'decimal:2',
        'total'    => 'decimal:2',
        'estado'   => 'boolean',
    ];

    public function calcularTotal()
    {
        $subtotal       = $this->detallesFactura->sum('subtotal');
        $iva            = round($subtotal * self::IVA_RATE, 2);
        $this->subtotal = $subtotal;
        $this->iva      = $iva;
        $this->total    = $subtotal + $iva;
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
