<?php

namespace App\Support;

use App\Models\Producto;
use App\Models\User;

/**
 * Menú lateral por secciones. Para agregar un módulo nuevo basta con sumar una entrada
 * a su sección; las secciones sin módulos visibles para el usuario no se muestran.
 *
 * Cada módulo: ruta, activo (patrón de routeIs), icono, etiqueta, buscar (palabras para el
 * buscador del menú), admin (solo administradores) y badge (closure que devuelve un número).
 */
class Menu
{
    public static function secciones(): array
    {
        return [
            'Ventas' => [
                ['ruta' => 'facturas.index', 'activo' => 'facturas.*', 'icono' => 'fa-file-invoice-dollar', 'etiqueta' => 'Facturas', 'buscar' => 'facturas ventas'],
                ['ruta' => 'clientes.index', 'activo' => 'clientes.*', 'icono' => 'fa-users', 'etiqueta' => 'Clientes', 'buscar' => 'clientes'],
                ['ruta' => 'vendedores.index', 'activo' => 'vendedores.*', 'icono' => 'fa-user-tie', 'etiqueta' => 'Vendedores', 'buscar' => 'vendedores'],
            ],
            'Compras' => [
                ['ruta' => 'compras.index', 'activo' => 'compras.*', 'icono' => 'fa-shopping-cart', 'etiqueta' => 'Compras', 'buscar' => 'compras órdenes'],
                ['ruta' => 'proveedores.index', 'activo' => 'proveedores.*', 'icono' => 'fa-truck', 'etiqueta' => 'Proveedores', 'buscar' => 'proveedores'],
            ],
            'Inventario' => [
                ['ruta' => 'productos.index', 'activo' => 'productos.*', 'icono' => 'fa-boxes', 'etiqueta' => 'Productos', 'buscar' => 'productos inventario stock',
                    'badge' => fn () => Producto::where('estado', 1)->whereColumn('stockActual', '<=', 'stockMinimo')->count()],
                ['ruta' => 'movimientos.index', 'activo' => 'movimientos.*', 'icono' => 'fa-history', 'etiqueta' => 'Kardex', 'buscar' => 'movimientos kardex stock historial'],
            ],
            'Cartera' => [
                ['ruta' => 'carteraClientes.index', 'activo' => 'carteraClientes.*', 'icono' => 'fa-wallet', 'etiqueta' => 'Cuentas por cobrar', 'buscar' => 'cartera clientes cuentas cobrar'],
                ['ruta' => 'carteraProveedores.index', 'activo' => 'carteraProveedores.*', 'icono' => 'fa-money-check-alt', 'etiqueta' => 'Cuentas por pagar', 'buscar' => 'cartera proveedores cuentas pagar'],
            ],
            'Caja' => [],
            'Reportes' => [],
            'Configuración' => [
                ['ruta' => 'usuarios.index', 'activo' => 'usuarios.*', 'icono' => 'fa-user-shield', 'etiqueta' => 'Usuarios', 'buscar' => 'usuarios cuentas roles administrador acceso', 'admin' => true],
                ['ruta' => 'auditoria.index', 'activo' => 'auditoria.*', 'icono' => 'fa-shield-alt', 'etiqueta' => 'Auditoría', 'buscar' => 'auditoria bitacora historial cambios usuarios', 'admin' => true],
            ],
        ];
    }

    /** Secciones con solo los módulos que el usuario puede ver; sin las secciones vacías. */
    public static function para(?User $usuario): array
    {
        return collect(self::secciones())
            ->map(fn ($modulos) => array_values(array_filter($modulos,
                fn ($m) => empty($m['admin']) || ($usuario?->esAdmin() ?? false))))
            ->filter()
            ->all();
    }
}
