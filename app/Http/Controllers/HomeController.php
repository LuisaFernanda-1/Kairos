<?php

namespace App\Http\Controllers;

use App\Models\DetalleFactura;
use App\Models\Factura;
use App\Models\Producto;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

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
            (SELECT COUNT(*) FROM cartera_proveedores WHERE saldo_pendiente > 0 AND anulada = 0) AS cartera_proveedores,
            (SELECT COUNT(*) FROM cartera_clientes WHERE saldo_pendiente > 0 AND anulada = 0)    AS cartera_clientes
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
            ->where('anulada', false)
            ->groupBy('mes')
            ->orderBy('mes')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->mes => $r->total]);

        $mesesLabels = [];
        $mesesData = [];
        for ($i = 5; $i >= 0; $i--) {
            $key = Carbon::now()->subMonths($i)->format('Y-m');
            $mesesLabels[] = Carbon::now()->subMonths($i)->locale('es')->isoFormat('MMM YY');
            $mesesData[] = (float) ($ventasPorMes[$key] ?? 0);
        }

        // Top 5 productos más vendidos
        $topProductos = DetalleFactura::select('producto_id', DB::raw('SUM(cantidad_producto) as total_vendido'))
            ->with('producto:id,nombre')
            ->whereHas('factura', fn ($q) => $q->where('anulada', false))
            ->groupBy('producto_id')
            ->orderByDesc('total_vendido')
            ->limit(5)
            ->get();

        // Cartera clientes — pendiente vs pagado en una sola query
        $carteraStats = DB::table('cartera_clientes')->selectRaw('
            SUM(CASE WHEN saldo_pendiente > 0 THEN saldo_pendiente ELSE 0 END) AS pendiente,
            SUM(CASE WHEN saldo_pendiente <= 0 THEN monto_total ELSE 0 END)    AS pagado
        ')->where('anulada', false)->first();

        // Cartera vencida: misma regla que CarteraCliente::estaVencido() (vencimiento ya pasado y con saldo).
        $carteraVencida = DB::table('cartera_clientes')
            ->where('saldo_pendiente', '>', 0)
            ->where('anulada', false)
            ->whereNotNull('fecha_vencimiento')
            ->where('fecha_vencimiento', '<', Carbon::now())
            ->selectRaw('SUM(saldo_pendiente) as monto, COUNT(*) as total')
            ->first();

        return view('home', [
            'clientes' => $counts?->clientes ?? 0,
            'proveedores' => $counts?->proveedores ?? 0,
            'facturas' => $counts?->facturas ?? 0,
            'productos' => $counts?->productos ?? 0,
            'compras' => $counts?->compras ?? 0,
            'vendedores' => $counts?->vendedores ?? 0,
            'carteraProveedores' => $counts?->cartera_proveedores ?? 0,
            'carteraClientes' => $counts?->cartera_clientes ?? 0,

            'productosStockBajo' => $productosStockBajo,
            'mesesLabels' => $mesesLabels,
            'mesesData' => $mesesData,
            'topProductos' => $topProductos,
            'carteraClientePendiente' => $carteraStats->pendiente ?? 0,
            'carteraClientePagado' => $carteraStats->pagado ?? 0,
            'carteraVencidaMonto' => $carteraVencida->monto ?? 0,
            'carteraVencidaCount' => $carteraVencida->total ?? 0,
        ]);
    }
}
