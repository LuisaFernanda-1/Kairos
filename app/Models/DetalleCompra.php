<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleCompra extends Model
{
    use Auditable, HasFactory;

    protected $table = 'detalle_compras';

    protected $primaryKey = 'id';

    protected $fillable = [
        'compra_id',
        'producto_id',
        'cantidad',
        'precio_unitario',
        'subtotal',
        'descuento_tipo',
        'descuento_valor',
        'iva_tasa',
        'base_gravable',
        'iva_linea',
    ];

    /**
     * Total de la línea con IVA y descuentos (lo que se le paga al proveedor por esta línea).
     *
     * Usar esto en reportes en lugar de `subtotal`: en compras `subtotal` es el BRUTO
     * (precio × cantidad) ANTES de descuentos de línea y del descuento general, mientras que en
     * facturas `subtotal` es el total neto. Compras antiguas (sin base_gravable) no tenían
     * descuentos, así que su bruto es también su total.
     */
    public function totalNeto(): float
    {
        if ($this->base_gravable !== null && $this->iva_linea !== null) {
            return round((float) $this->base_gravable + (float) $this->iva_linea, 2);
        }

        return round((float) $this->subtotal, 2);
    }

    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
