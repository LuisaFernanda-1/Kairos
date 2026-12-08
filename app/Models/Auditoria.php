<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use LogicException;

class Auditoria extends Model
{
    protected $table = 'auditorias';

    // La bitácora es de solo inserción.
    public const UPDATED_AT = null;

    public const EVENTOS = [
        'creado' => 'Creado',
        'actualizado' => 'Actualizado',
        'eliminado' => 'Eliminado',
        'login' => 'Inicio de sesión',
        'logout' => 'Cierre de sesión',
        'login_fallido' => 'Intento fallido',
    ];

    public const MODULOS = [
        Producto::class => 'Productos',
        Cliente::class => 'Clientes',
        Proveedor::class => 'Proveedores',
        Vendedor::class => 'Vendedores',
        Factura::class => 'Facturas',
        DetalleFactura::class => 'Detalle de facturas',
        Compra::class => 'Compras',
        DetalleCompra::class => 'Detalle de compras',
        CarteraCliente::class => 'Cartera de clientes',
        CarteraProveedor::class => 'Cartera de proveedores',
        Abono::class => 'Abonos',
        User::class => 'Usuarios',
    ];

    /** Nombre legible de cada columna auditada; las que no están se muestran humanizadas. */
    public const CAMPOS = [
        'id' => 'ID',
        'activo' => 'Activo',
        'anulada' => 'Anulada',
        'anulado' => 'Anulado',
        'anulada_por' => 'Anulada por',
        'anulado_por' => 'Anulado por',
        'anulado_en' => 'Fecha de anulación',
        'fecha_anulacion' => 'Fecha de anulación',
        'motivo_anulacion' => 'Motivo de anulación',
        'base_gravable' => 'Base gravable',
        'cantidad' => 'Cantidad',
        'cantidad_producto' => 'Cantidad',
        'carterable_id' => 'Cartera',
        'carterable_type' => 'Tipo de cartera',
        'clave_envio' => 'Clave de envío',
        'cliente_id' => 'Cliente',
        'compra_id' => 'Compra',
        'factura_id' => 'Factura',
        'producto_id' => 'Producto',
        'proveedor_id' => 'Proveedor',
        'vendedor_id' => 'Vendedor',
        'correo_electronico' => 'Correo electrónico',
        'email' => 'Correo',
        'email_verified_at' => 'Correo verificado',
        'descuento_general_tipo' => 'Tipo de descuento general',
        'descuento_general_valor' => 'Descuento general',
        'descuento_tipo' => 'Tipo de descuento',
        'descuento_valor' => 'Descuento',
        'direccion' => 'Dirección',
        'estado' => 'Estado',
        'fecha' => 'Fecha',
        'fecha_compra' => 'Fecha de compra',
        'fecha_pago' => 'Fecha de pago',
        'fecha_registro' => 'Fecha de registro',
        'fecha_vencimiento' => 'Vencimiento',
        'iva' => 'IVA',
        'iva_linea' => 'IVA de la línea',
        'iva_tarifa' => 'Tarifa de IVA',
        'iva_tasa' => 'Tarifa de IVA',
        'iva_total' => 'IVA total',
        'metodo_pago' => 'Método de pago',
        'monto' => 'Monto',
        'monto_total' => 'Monto total',
        'municipio' => 'Municipio',
        'name' => 'Nombre',
        'nit' => 'NIT',
        'nombre' => 'Nombre',
        'nombre_tienda' => 'Nombre de la tienda',
        'numero' => 'Número',
        'observacion' => 'Observación',
        'observaciones' => 'Observaciones',
        'password' => 'Contraseña',
        'precio_compra' => 'Precio de compra',
        'precio_unitario' => 'Precio unitario',
        'precio_venta1' => 'Precio de venta 1',
        'precio_venta2' => 'Precio de venta 2',
        'precio_venta3' => 'Precio de venta 3',
        'redondeo' => 'Ajuste al peso',
        'regimen_tributario' => 'Régimen tributario',
        'registrado_por' => 'Registrado por',
        'rol' => 'Rol',
        'saldo_pendiente' => 'Saldo pendiente',
        'stockActual' => 'Stock actual',
        'stockMinimo' => 'Stock mínimo',
        'subtotal' => 'Subtotal',
        'subtotal_base' => 'Subtotal (base)',
        'telefono' => 'Teléfono',
        'tipo_persona' => 'Tipo de persona',
        'total' => 'Total',
        'total_compra' => 'Total de la compra',
    ];

    public static function campoTexto(string $campo): string
    {
        return self::CAMPOS[$campo] ?? ucfirst(str_replace('_', ' ', \Illuminate\Support\Str::snake($campo)));
    }

    /** Etiquetas de los campos que cambiaron (solo en actualizaciones). */
    public function camposCambiados(): array
    {
        if ($this->evento !== 'actualizado') {
            return [];
        }

        return array_map([self::class, 'campoTexto'], array_keys($this->valores_nuevos ?? []));
    }

    protected $fillable = [
        'user_id',
        'usuario_nombre',
        'evento',
        'auditable_type',
        'auditable_id',
        'valores_anteriores',
        'valores_nuevos',
        'ip_address',
        'user_agent',
        'url',
    ];

    protected $casts = [
        'valores_anteriores' => 'array',
        'valores_nuevos' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los registros de auditoría no se pueden modificar.'));
        static::deleting(fn () => throw new LogicException('Los registros de auditoría no se pueden eliminar.'));
    }

    /**
     * Registra un evento con el usuario y el contexto de la petición actual.
     */
    public static function registrar(string $evento, ?Model $modelo = null, ?array $anteriores = null, ?array $nuevos = null, $usuario = null): self
    {
        $usuario ??= Auth::user();
        $enConsola = app()->runningInConsole() && ! app()->runningUnitTests();

        return static::create([
            'user_id' => $usuario?->getKey(),
            'usuario_nombre' => $usuario?->name ?? ($enConsola ? 'Sistema (consola)' : null),
            'evento' => $evento,
            'auditable_type' => $modelo ? $modelo->getMorphClass() : null,
            'auditable_id' => $modelo?->getKey(),
            'valores_anteriores' => $anteriores ?: null,
            'valores_nuevos' => $nuevos ?: null,
            'ip_address' => $enConsola ? null : Request::ip(),
            'user_agent' => $enConsola ? null : mb_substr((string) Request::userAgent(), 0, 500),
            'url' => $enConsola ? null : mb_substr(Request::fullUrl(), 0, 500),
        ]);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function auditable()
    {
        return $this->morphTo();
    }

    public function eventoTexto(): string
    {
        return self::EVENTOS[$this->evento] ?? ucfirst($this->evento);
    }

    /**
     * Enlace a la ficha del registro auditado, si el módulo tiene una y el registro no se eliminó.
     */
    public function urlRegistro(): ?string
    {
        $rutas = [
            Producto::class => 'productos.show',
            Cliente::class => 'clientes.show',
            Proveedor::class => 'proveedores.show',
            Vendedor::class => 'vendedores.show',
            Factura::class => 'facturas.show',
            Compra::class => 'compras.show',
            CarteraCliente::class => 'carteraClientes.show',
            CarteraProveedor::class => 'carteraProveedores.show',
        ];

        if ($this->evento === 'eliminado' || ! isset($rutas[$this->auditable_type])) {
            return null;
        }

        return route($rutas[$this->auditable_type], $this->auditable_id);
    }

    public function moduloTexto(): string
    {
        if (! $this->auditable_type) {
            return 'Sesión';
        }

        return self::MODULOS[$this->auditable_type] ?? class_basename($this->auditable_type);
    }
}
