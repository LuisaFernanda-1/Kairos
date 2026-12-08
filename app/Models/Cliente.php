<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    use Auditable, HasFactory;

    protected $table = 'clientes';

    protected $primaryKey = 'id';

    protected $fillable = [
        'nombre',
        'tipo_persona',
        'regimen_tributario',
        'telefono',
        'direccion',
        'municipio',
        'nit',
        'correo_electronico',
        'estado',
        'registrado_por',
        'nombre_tienda',
    ];

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'cliente_id');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
