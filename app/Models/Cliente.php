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
        'plazo_credito_dias',
    ];

    /** Plazo de crédito que se usa si el cliente no tiene uno propio. */
    public const PLAZO_CREDITO_DEFECTO = 30;

    protected $casts = [
        'plazo_credito_dias' => 'integer',
    ];

    /** Filtros del listado: q (nombre, tienda, NIT o teléfono) y estado (activo|inactivo). */
    public function scopeFiltrarListado($query, array $filtros)
    {
        if (isset($filtros['estado'])) {
            $query->where('estado', $filtros['estado'] === 'activo' ? 1 : 0);
        }

        $texto = trim((string) ($filtros['q'] ?? ''));
        if ($texto !== '') {
            $query->where(fn ($q) => $q->where('nombre', 'like', '%'.$texto.'%')
                ->orWhere('nombre_tienda', 'like', '%'.$texto.'%')
                ->orWhere('nit', 'like', '%'.$texto.'%')
                ->orWhere('telefono', 'like', '%'.$texto.'%'));
        }

        return $query;
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'cliente_id');
    }

    public function registradoPor()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
