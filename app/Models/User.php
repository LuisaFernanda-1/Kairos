<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use Auditable, HasFactory, Notifiable;

    public const ROL_ADMIN = 'admin';

    public const ROL_USUARIO = 'usuario';

    public const ROLES = [
        self::ROL_ADMIN => 'Administrador',
        self::ROL_USUARIO => 'Usuario',
    ];

    protected $attributes = [
        'rol' => self::ROL_USUARIO,
        'activo' => true,
        'debe_cambiar_password' => false,
    ];

    /**
     * The attributes that are mass assignable.
     *
     * `rol`, `activo` y `debe_cambiar_password` se excluyen a propósito: solo los asigna explícitamente
     * un administrador (pantalla de Usuarios o comando usuarios:rol).
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'debe_cambiar_password' => 'boolean',
        ];
    }

    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    /**
     * Indica si este usuario es el único administrador activo. En ese caso no se le
     * puede quitar el rol ni desactivar, para que el sistema no quede sin administrador.
     */
    public function esUltimoAdminActivo(): bool
    {
        return $this->esAdmin()
            && $this->activo
            && static::where('rol', self::ROL_ADMIN)->where('activo', true)->count() === 1;
    }

    public function compras()
    {
        return $this->hasMany(Compra::class, 'registrado_por');
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'registrado_por');
    }

    public function clientesRegistrados()
    {
        return $this->hasMany(Cliente::class, 'registrado_por');
    }

    public function proveedoresRegistrados()
    {
        return $this->hasMany(Proveedor::class, 'registrado_por');
    }

    public function productosRegistrados()
    {
        return $this->hasMany(Producto::class, 'registrado_por');
    }
}
