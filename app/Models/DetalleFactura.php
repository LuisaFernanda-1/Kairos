<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleFactura extends Model
{
    use Auditable, HasFactory;

    protected $table = 'detalle_facturas';

    protected $primaryKey = 'id';

    protected $fillable = [
        'factura_id',
        'producto_id',
        'cantidad_producto',
        'precio_unitario', // Añadido
        'subtotal', // Añadido
        'descuento_tipo',
        'descuento_valor',
        'base_gravable',
        'iva_linea',
    ];

    /**
     * Total de la línea con IVA y descuentos (lo que paga el cliente por esta línea).
     *
     * Usar esto en reportes en lugar de `subtotal`, porque `subtotal` cambió de significado:
     *  - Esquema actual (base_gravable/iva_linea poblados): subtotal = total neto con IVA incluido.
     *  - Facturas antiguas (antes del IVA incluido, base_gravable NULL): subtotal = precio × cantidad
     *    SIN IVA; el IVA se sumaba solo en la cabecera de la factura.
     * En compras `subtotal` es otra cosa (bruto antes de descuentos): ver DetalleCompra::totalNeto().
     */
    public function totalNeto(): float
    {
        if ($this->base_gravable !== null && $this->iva_linea !== null) {
            return round((float) $this->base_gravable + (float) $this->iva_linea, 2);
        }

        return round((float) $this->subtotal * (1 + Factura::TARIFA_FACTURAS_ANTIGUAS / 100), 2);
    }

    public function factura()
    {
        return $this->belongsTo(Factura::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
