<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    use Auditable, HasFactory;

    protected $table = 'proveedores';

    protected $primaryKey = 'id';

    protected $fillable = [
        'nombre',
        'tipo_persona',
        'regimen_tributario',
        'nit',
        'telefono',
        'correo_electronico',
        'direccion',
        'municipio',
        'estado',
        'registrado_por',
    ];

    public function productos()
    {
        return $this->hasMany(Producto::class);
    }

    public function facturasCompra()
    {
        return $this->hasMany(Compra::class, 'proveedor_id');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
