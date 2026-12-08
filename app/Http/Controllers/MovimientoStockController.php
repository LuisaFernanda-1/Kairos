<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\MovimientoStock;
use App\Models\Producto;
use Illuminate\Http\Request;

class MovimientoStockController extends Controller
{
    public function index(Request $request)
    {
        $query = MovimientoStock::with(['producto', 'registradoPor'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('producto_id')) {
            $query->where('producto_id', $request->producto_id);
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->fecha_hasta);
        }

        $movimientos = $query->paginate(50)->withQueryString();
        $productos = Producto::orderBy('nombre')->get();

        // referencia_id guarda el id de la factura; en pantalla se muestra su número (consecutivo).
        $idsFactura = $movimientos->getCollection()
            ->filter(fn ($m) => str_contains((string) $m->referencia_tipo, 'factura'))
            ->pluck('referencia_id')->unique();
        $numerosFactura = Factura::whereIn('id', $idsFactura)->pluck('numero', 'id');

        return view('movimientos.index', compact('movimientos', 'productos', 'numerosFactura'));
    }
}
