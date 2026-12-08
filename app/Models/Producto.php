<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use Auditable, HasFactory;

    protected $table = 'productos';

    protected $primaryKey = 'id';

    protected $fillable = [
        'proveedor_id',
        'nombre',
        'precio_compra',
        'precio_venta1',
        'precio_venta2',
        'precio_venta3',
        'stockActual',
        'stockMinimo',
        'estado',
        'registrado_por',
    ];

    /** Filtros del listado: q (nombre o proveedor), estado (activo|inactivo) y stock_bajo. */
    public function scopeFiltrarListado($query, array $filtros)
    {
        if (isset($filtros['estado'])) {
            $query->where('estado', $filtros['estado'] === 'activo' ? 1 : 0);
        }

        if (! empty($filtros['stock_bajo'])) {
            $query->whereColumn('stockActual', '<=', 'stockMinimo');
        }

        $texto = trim((string) ($filtros['q'] ?? ''));
        if ($texto !== '') {
            $query->where(fn ($q) => $q->where('nombre', 'like', '%'.$texto.'%')
                ->orWhereHas('proveedor', fn ($p) => $p->where('nombre', 'like', '%'.$texto.'%')));
        }

        return $query;
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function detallesFactura()
    {
        return $this->hasMany(DetalleFactura::class, 'producto_id');
    }

    public function detallesCompra()
    {
        return $this->hasMany(DetalleCompra::class, 'producto_id');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoStock::class, 'producto_id');
    }

    public function estaStockBajo(): bool
    {
        return $this->stockActual <= $this->stockMinimo;
    }
}
