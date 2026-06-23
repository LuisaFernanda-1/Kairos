<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\CarteraProveedoresController;
use App\Http\Controllers\CarteraClientesController;
use App\Http\Controllers\VendedorController;
use App\Http\Controllers\MovimientoStockController;

use Illuminate\Support\Facades\Auth;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');

    Route::resource('productos', ProductoController::class);
    Route::resource('clientes', ClienteController::class);


    Route::resource('proveedores', ProveedorController::class)->parameters([
        'proveedores' => 'proveedor'
    ]);
    Route::controller(VendedorController::class)->group(function () {
    Route::get('vendedores', 'index')->name('vendedores.index');
    Route::get('vendedores/create', 'create')->name('vendedores.create');
    Route::post('vendedores', 'store')->name('vendedores.store');
    Route::get('vendedores/{vendedor}', 'show')->name('vendedores.show');
    Route::get('vendedores/{vendedor}/edit', 'edit')->name('vendedores.edit');
    Route::put('vendedores/{vendedor}', 'update')->name('vendedores.update');
    Route::delete('vendedores/{vendedor}', 'destroy')->name('vendedores.destroy');
    });
    Route::resource('facturas', FacturaController::class);
    Route::resource('compras', CompraController::class);
    Route::resource('carteraProveedores', CarteraProveedoresController::class)->parameters([
        'carteraProveedores' => 'carteraProveedor'
    ]);
    Route::resource('carteraClientes', CarteraClientesController::class);
    Route::get('movimientos', [MovimientoStockController::class, 'index'])->name('movimientos.index');

    Route::get('compras/create', [CompraController::class, 'create'])->name('compras.create');
    Route::get('/compras/productos-por-proveedor/{proveedorId}', [CompraController::class, 'productosPorProveedor'])
        ->name('compras.productosPorProveedor');

    Route::get('compras/pdf/{id}', [CompraController::class, 'generatePDF'])->name('compras.pdf');
    Route::get('facturas/pdf/{id}', [FacturaController::class, 'generatePDF'])->name('facturas.pdf');

    Route::post('productos/quick-store', [ProductoController::class, 'quickStore'])->name('productos.quickStore');
    Route::get('cambioestadoproducto', [ProductoController::class, 'cambioestadoproducto'])->name('cambioestadoproducto');
    Route::get('cambioestadocliente', [ClienteController::class, 'cambioestadocliente'])->name('cambioestadocliente');
    Route::get('cambioestadoproveedor', [ProveedorController::class, 'cambioestadoproveedor'])->name('cambioestadoproveedor');
    Route::get('cambioestadovendedor', [VendedorController::class, 'cambioestadovendedor'])->name('cambioestadovendedor');
    Route::get('cambioestadofactura', [FacturaController::class, 'cambioestadofactura'])->name('cambioestadofactura');
    Route::get('cambioestadocompra', [CompraController::class, 'cambioestadocompra'])->name('cambioestadocompra');

    Route::get('cambioestadocarteracliente', [CarteraClientesController::class, 'cambioestadocarteracliente'])->name('cambioestadocarteracliente');
    Route::get('cambioestadocarteraproveedor', [CarteraProveedoresController::class, 'cambioestadocarteraproveedor'])->name('cambioestadocarteraproveedor');
    Route::post('carteraClientes/{id}/abono', [CarteraClientesController::class, 'registrarAbono'])->name('carteraClientes.abono');
    Route::post('carteraProveedores/{id}/abono', [CarteraProveedoresController::class, 'registrarAbono'])->name('carteraProveedores.abono');
});

Route::get('/dashboard', function () {
    $clientes = \App\Models\Cliente::count();
    $proveedores = \App\Models\Proveedor::count();
    $facturas = \App\Models\Factura::count();
    $productos = \App\Models\Producto::count();
    $compras = \App\Models\Compra::count();
    $carteraProveedores = \App\Models\CarteraProveedor::count();
    $carteraClientes = \App\Models\CarteraCliente::count();
    $vendedores = \App\Models\Vendedor::count();

    return view('home', compact('clientes', 'proveedores', 'facturas', 'productos', 'compras', 'carteraProveedores', 'carteraClientes', 'vendedores'));
})->name('dashboard');

Auth::routes();

// RUTA TEMPORAL - BORRAR DESPUÉS DE INSTALAR EN EL SERVIDOR
Route::get('/kairos-setup-install', function () {
    try {
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        return '<h2 style="color:green">✅ Base de datos creada exitosamente.</h2><p>Usuario: admin@kairos.com | Contraseña: kairos2024</p><p><strong>BORRA esta ruta del archivo routes/web.php ahora.</strong></p>';
    } catch (\Exception $e) {
        return '<h2 style="color:red">❌ Error:</h2><pre>' . $e->getMessage() . '</pre>';
    }
});
