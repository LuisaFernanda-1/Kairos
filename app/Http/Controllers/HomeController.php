<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cliente;
use App\Models\Proveedor;
use App\Models\Factura;
use App\Models\Producto;
use App\Models\Compra;
use App\Models\CarteraProveedor;
use App\Models\CarteraCliente;
use App\Models\Vendedor;
use App\Models\DetalleFactura;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        // Contadores en una sola query
        $counts = DB::table('clientes')->selectRaw('
            (SELECT COUNT(*) FROM clientes)           AS clientes,
            (SELECT COUNT(*) FROM proveedores)        AS proveedores,
            (SELECT COUNT(*) FROM facturas)           AS facturas,
            (SELECT COUNT(*) FROM productos)          AS productos,
            (SELECT COUNT(*) FROM compras)            AS compras,
            (SELECT COUNT(*) FROM vendedores)         AS vendedores,
            (SELECT COUNT(*) FROM cartera_proveedores) AS cartera_proveedores,
            (SELECT COUNT(*) FROM cartera_clientes)   AS cartera_clientes
        ')->first();

        // Stock bajo — solo columnas necesarias
        $productosStockBajo = Producto::where('estado', 1)
            ->whereColumn('stockActual', '<=', 'stockMinimo')
            ->with('proveedor:id,nombre')
            ->select('id', 'nombre', 'stockActual', 'stockMinimo', 'proveedor_id')
            ->orderBy('stockActual')
            ->get();

        // Ventas por mes (últimos 6 meses)
        $ventasPorMes = Factura::select(
                DB::raw("DATE_FORMAT(fecha, '%Y-%m') as mes"),
                DB::raw('SUM(total) as total')
            )
            ->where('fecha', '>=', Carbon::now()->subMonths(5)->startOfMonth())
            ->groupBy('mes')
            ->orderBy('mes')
            ->get()
            ->mapWithKeys(fn($r) => [$r->mes => $r->total]);

        $mesesLabels = [];
        $mesesData   = [];
        for ($i = 5; $i >= 0; $i--) {
            $key = Carbon::now()->subMonths($i)->format('Y-m');
            $mesesLabels[] = Carbon::now()->subMonths($i)->locale('es')->isoFormat('MMM YY');
            $mesesData[]   = (float) ($ventasPorMes[$key] ?? 0);
        }

        // Top 5 productos más vendidos
        $topProductos = DetalleFactura::select('producto_id', DB::raw('SUM(cantidad_producto) as total_vendido'))
            ->with('producto:id,nombre')
            ->groupBy('producto_id')
            ->orderByDesc('total_vendido')
            ->limit(5)
            ->get();

        // Cartera clientes — pendiente vs pagado en una sola query
        $carteraStats = DB::table('cartera_clientes')->selectRaw('
            SUM(CASE WHEN saldo_pendiente > 0 THEN saldo_pendiente ELSE 0 END) AS pendiente,
            SUM(CASE WHEN saldo_pendiente <= 0 THEN monto_total ELSE 0 END)    AS pagado
        ')->first();

        // Cartera vencida — una sola query
        $carteraVencida = DB::table('cartera_clientes')
            ->join('facturas', 'cartera_clientes.factura_id', '=', 'facturas.id')
            ->where('cartera_clientes.saldo_pendiente', '>', 0)
            ->where('facturas.fecha', '<', Carbon::now()->subDays(30))
            ->selectRaw('SUM(cartera_clientes.saldo_pendiente) as monto, COUNT(*) as total')
            ->first();

        return view('home', [
            'clientes'           => $counts->clientes,
            'proveedores'        => $counts->proveedores,
            'facturas'           => $counts->facturas,
            'productos'          => $counts->productos,
            'compras'            => $counts->compras,
            'vendedores'         => $counts->vendedores,
            'carteraProveedores' => $counts->cartera_proveedores,
            'carteraClientes'    => $counts->cartera_clientes,

            'productosStockBajo'      => $productosStockBajo,
            'mesesLabels'             => $mesesLabels,
            'mesesData'               => $mesesData,
            'topProductos'            => $topProductos,
            'carteraClientePendiente' => $carteraStats->pendiente ?? 0,
            'carteraClientePagado'    => $carteraStats->pagado    ?? 0,
            'carteraVencidaMonto'     => $carteraVencida->monto   ?? 0,
            'carteraVencidaCount'     => $carteraVencida->total   ?? 0,
        ]);
    }
}
