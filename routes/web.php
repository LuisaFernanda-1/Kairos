<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\CarteraClientesController;
use App\Http\Controllers\CarteraProveedoresController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\FacturaExportacionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MovimientoStockController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\VendedorController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Cambio de la propia contraseña (obligatorio en el primer ingreso: middleware CambioPasswordPendiente).
    Route::get('perfil/password', [PerfilController::class, 'password'])->name('perfil.password');
    Route::put('perfil/password', [PerfilController::class, 'actualizarPassword'])->name('perfil.password.actualizar');

    // Eliminar, anular y cambiar estados es solo para administradores (grupo 'admin' más abajo).
    Route::resource('productos', ProductoController::class)->except('destroy');
    Route::resource('clientes', ClienteController::class)->except('destroy');

    Route::resource('proveedores', ProveedorController::class)->except('destroy')->parameters([
        'proveedores' => 'proveedor',
    ]);
    Route::controller(VendedorController::class)->group(function () {
        Route::get('vendedores', 'index')->name('vendedores.index');
        Route::get('vendedores/create', 'create')->name('vendedores.create');
        Route::post('vendedores', 'store')->name('vendedores.store');
        Route::get('vendedores/{vendedor}', 'show')->name('vendedores.show');
        Route::get('vendedores/{vendedor}/edit', 'edit')->name('vendedores.edit');
        Route::put('vendedores/{vendedor}', 'update')->name('vendedores.update');
    });
    // Las facturas no se eliminan: se anulan (ruta facturas.anular, solo administradores).
    // Sin 'edit': no hay pantalla de edición. 'update' solo corrige datos no contables (ver FacturaController::update).
    Route::resource('facturas', FacturaController::class)->except(['destroy', 'edit']);
    Route::resource('compras', CompraController::class)->except(['destroy', 'edit', 'update']);
    // Las carteras solo se consultan: se crean con su factura/compra y se mueven con abonos.
    Route::resource('carteraProveedores', CarteraProveedoresController::class)->only(['index', 'show'])->parameters([
        'carteraProveedores' => 'carteraProveedor',
    ]);
    Route::resource('carteraClientes', CarteraClientesController::class)->only(['index', 'show']);
    Route::get('movimientos', [MovimientoStockController::class, 'index'])->name('movimientos.index');

    Route::middleware('admin')->group(function () {
        Route::get('auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::get('auditoria/{auditoria}', [AuditoriaController::class, 'show'])->name('auditoria.show');

        Route::resource('usuarios', UsuarioController::class)
            ->except(['show', 'destroy'])
            ->parameters(['usuarios' => 'usuario']);
        Route::post('cambioestadousuario', [UsuarioController::class, 'cambioestadousuario'])->name('cambioestadousuario');

        // Eliminaciones.
        Route::delete('productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');
        Route::delete('clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');
        Route::delete('proveedores/{proveedor}', [ProveedorController::class, 'destroy'])->name('proveedores.destroy');
        Route::delete('vendedores/{vendedor}', [VendedorController::class, 'destroy'])->name('vendedores.destroy');
        Route::delete('compras/{compra}', [CompraController::class, 'destroy'])->name('compras.destroy');

        // Anulaciones.
        Route::post('facturas/{id}/anular', [FacturaController::class, 'anular'])->name('facturas.anular');
        Route::post('compras/{id}/anular', [CompraController::class, 'anular'])->name('compras.anular');
        Route::delete('carteraClientes/{id}/abono/{abono}/anular', [CarteraClientesController::class, 'anularAbono'])->name('carteraClientes.abono.anular');
        Route::delete('carteraProveedores/{id}/abono/{abono}/anular', [CarteraProveedoresController::class, 'anularAbono'])->name('carteraProveedores.abono.anular');

        // Ajuste manual de inventario: queda en el kardex con su motivo.
        Route::post('productos/{producto}/ajustar-stock', [ProductoController::class, 'ajustarStock'])->name('productos.ajustarStock');

        // Cambios de estado.
        Route::post('cambioestadoproducto', [ProductoController::class, 'cambioestadoproducto'])->name('cambioestadoproducto');
        Route::post('cambioestadocliente', [ClienteController::class, 'cambioestadocliente'])->name('cambioestadocliente');
        Route::post('cambioestadoproveedor', [ProveedorController::class, 'cambioestadoproveedor'])->name('cambioestadoproveedor');
        Route::post('cambioestadovendedor', [VendedorController::class, 'cambioestadovendedor'])->name('cambioestadovendedor');
        Route::post('cambioestadofactura', [FacturaController::class, 'cambioestadofactura'])->name('cambioestadofactura');
        Route::post('cambioestadocompra', [CompraController::class, 'cambioestadocompra'])->name('cambioestadocompra');
        Route::post('cambioestadocarteraproveedor', [CarteraProveedoresController::class, 'cambioestadocarteraproveedor'])->name('cambioestadocarteraproveedor');
    });

    Route::get('/compras/productos-por-proveedor/{proveedorId}', [CompraController::class, 'productosPorProveedor'])
        ->name('compras.productosPorProveedor');

    Route::get('compras/pdf/{id}', [CompraController::class, 'generatePDF'])->name('compras.pdf');
    Route::get('facturas/pdf/{id}', [FacturaController::class, 'generatePDF'])->name('facturas.pdf');

    // Exportaciones del listado con los mismos filtros de la pantalla (desde, hasta, estado, q).
    Route::controller(FacturaExportacionController::class)->prefix('facturas/exportar')->group(function () {
        Route::get('pdf', 'pdf')->name('facturas.exportar.pdf');
        Route::get('excel', 'excel')->name('facturas.exportar.excel');
        Route::get('imprimir', 'imprimir')->name('facturas.imprimir');
    });
    Route::post('facturas/{id}/pagar', [FacturaController::class, 'pagarFactura'])->name('facturas.pagar');

    Route::post('productos/quick-store', [ProductoController::class, 'quickStore'])->name('productos.quickStore');
    Route::post('compras/{id}/pagar', [CompraController::class, 'pagarCompra'])->name('compras.pagar');

    Route::post('carteraClientes/{id}/abono', [CarteraClientesController::class, 'registrarAbono'])->name('carteraClientes.abono');
    Route::post('carteraProveedores/{id}/abono', [CarteraProveedoresController::class, 'registrarAbono'])->name('carteraProveedores.abono');
});

// Registro público deshabilitado: las cuentas las crea un administrador en Usuarios.
Auth::routes(['register' => false]);
