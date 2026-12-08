<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroCatalogoRequest;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Support\Dinero;
use App\Support\ExportadorListado;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductoController extends Controller
{
    public function create()
    {
        $productos = Producto::where('estado', '=', '1')->orderBy('nombre')->get();
        $proveedores = Proveedor::where('estado', '=', '1')->orderBy('nombre')->get();

        return view('productos.create', compact('productos', 'proveedores'));
    }

    public function index(FiltroCatalogoRequest $request)
    {
        $filtros = $request->filtros();
        $consulta = Producto::with('proveedor:id,nombre')->filtrarListado($filtros);

        if ($formato = $request->exportar()) {
            return ExportadorListado::responder($formato, 'Reporte de productos', [
                ['titulo' => 'ID', 'ancho' => 6], ['titulo' => 'Producto', 'ancho' => 34], ['titulo' => 'Proveedor', 'ancho' => 24],
                ['titulo' => 'Precio compra', 'tipo' => 'dinero', 'ancho' => 14], ['titulo' => 'Precio 1', 'tipo' => 'dinero', 'ancho' => 14],
                ['titulo' => 'Precio 2', 'tipo' => 'dinero', 'ancho' => 14], ['titulo' => 'Precio 3', 'tipo' => 'dinero', 'ancho' => 14],
                ['titulo' => 'Stock', 'ancho' => 8], ['titulo' => 'Mínimo', 'ancho' => 8], ['titulo' => 'Estado', 'ancho' => 10],
            ], $consulta->orderBy('nombre')->get()->map(fn (Producto $p) => [
                $p->id, $p->nombre, $p->proveedor->nombre ?? '—', (float) $p->precio_compra, (float) $p->precio_venta1,
                (float) $p->precio_venta2, (float) $p->precio_venta3, (string) $p->stockActual, (string) $p->stockMinimo,
                $p->estado ? 'Activo' : 'Inactivo',
            ]), $request->resumen(), 'productos_'.now()->format('Y-m-d'));
        }

        return view('productos.index', [
            'productos' => $consulta->orderBy('nombre')->paginate(self::POR_PAGINA)->withQueryString(),
            'indicadores' => [
                'total' => Producto::count(),
                'activos' => Producto::where('estado', 1)->count(),
                'stockBajo' => Producto::whereColumn('stockActual', '<=', 'stockMinimo')->count(),
                'inactivos' => Producto::where('estado', 0)->count(),
            ],
            'filtros' => $filtros,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'precio_compra' => ['required', 'string', 'regex:'.Dinero::REGEX],
            'precio_venta1' => ['required', 'string', 'regex:'.Dinero::REGEX],
            'precio_venta2' => ['nullable', 'string', 'regex:'.Dinero::REGEX],
            'precio_venta3' => ['nullable', 'string', 'regex:'.Dinero::REGEX],
            'stockActual' => 'required|integer|min:0',
            'stockMinimo' => 'required|integer',
            'proveedor_id' => 'required|exists:proveedores,id',
            'estado' => 'required|boolean',
        ], ['regex' => Dinero::MENSAJE]);

        // "15.000,50" -> 15000.50 (formato ya validado con Dinero::REGEX).
        foreach (['precio_compra', 'precio_venta1', 'precio_venta2', 'precio_venta3'] as $campo) {
            $validated[$campo] = Dinero::parsear($validated[$campo] ?? null);
        }
        $validated['registrado_por'] = Auth::user()->id;

        DB::transaction(function () use ($validated) {
            $producto = Producto::create($validated);

            // El stock inicial también es una entrada: queda en el kardex.
            if ($producto->stockActual > 0) {
                MovimientoStock::create([
                    'producto_id' => $producto->id,
                    'tipo' => 'entrada',
                    'cantidad' => $producto->stockActual,
                    'stock_antes' => 0,
                    'stock_despues' => $producto->stockActual,
                    'referencia_tipo' => 'inventario_inicial',
                    'referencia_id' => $producto->id,
                    'observaciones' => 'Inventario inicial al crear el producto',
                    'registrado_por' => Auth::id(),
                ]);
            }
        });

        return redirect()->route('productos.index')->with('successMsg', 'El producto fue registrado exitosamente');
    }

    public function destroy(Producto $producto)
    {
        // Su kardex es historial de inventario: no se pierde. La base de datos también lo impide.
        if ($producto->movimientos()->exists()) {
            return redirect()->route('productos.index')
                ->withErrors('El producto "'.$producto->nombre.'" tiene movimientos de inventario y no puede eliminarse. Desactívelo en su lugar.');
        }

        try {
            $producto->delete();

            return redirect()->route('productos.index')->with('successMsg', 'El producto fue eliminado exitosamente');
        } catch (QueryException $e) {
            Log::error('Error al eliminar producto: '.$e->getMessage());

            return redirect()->route('productos.index')->withErrors('El producto tiene información relacionada. No puede ser eliminado.');
        } catch (Exception $e) {
            Log::error('Error inesperado al eliminar producto: '.$e->getMessage());

            return redirect()->route('productos.index')->withErrors('Ocurrió un error inesperado al eliminar el producto.');
        }
    }

    public function cambioestadoproducto(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer|exists:productos,id',
            'estado' => 'required|boolean',
        ]);

        $producto = Producto::findOrFail($validated['id']);
        $producto->estado = $validated['estado'];
        $producto->save();

        return response()->json(['success' => true, 'message' => 'Estado actualizado correctamente.']);
    }

    public function show($id)
    {
        $producto = Producto::with(['proveedor', 'registradoPor'])->findOrFail($id);

        return view('productos.show', compact('producto'));
    }

    public function edit($id)
    {
        $producto = Producto::findOrFail($id);
        $proveedores = Proveedor::all();

        return view('productos.edit', compact('producto', 'proveedores'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'precio_venta1' => ['required', 'string', 'regex:'.Dinero::REGEX],
            'precio_venta2' => ['nullable', 'string', 'regex:'.Dinero::REGEX],
            'precio_venta3' => ['nullable', 'string', 'regex:'.Dinero::REGEX],
            'stockMinimo' => 'required|integer|min:0',
            // stockActual no se edita aquí: cambia con compras, ventas, anulaciones o
            // con un ajuste de inventario (ajustarStock), y todo queda en el kardex.
            'proveedor_id' => 'required|exists:proveedores,id',
            'estado' => 'required|boolean',
        ], ['regex' => Dinero::MENSAJE]);

        // "15.000,50" -> 15000.50 (formato ya validado con Dinero::REGEX).
        // precio_compra no se edita aquí: lo actualizan las compras.
        foreach (['precio_venta1', 'precio_venta2', 'precio_venta3'] as $campo) {
            $validated[$campo] = Dinero::parsear($validated[$campo] ?? null);
        }

        $producto = Producto::findOrFail($id);
        $producto->update($validated);

        return redirect()->route('productos.index')->with('successMsg', 'El producto fue actualizado correctamente');
    }

    /**
     * Ajuste manual de inventario (conteo físico, merma, daño...). Solo administradores.
     * Deja un movimiento 'ajuste' en el kardex con el stock anterior, el nuevo y el motivo.
     */
    public function ajustarStock(Request $request, Producto $producto)
    {
        $validated = $request->validate([
            'nuevo_stock' => 'required|integer|min:0',
            'motivo' => 'required|string|min:3|max:200',
        ]);

        $resultado = DB::transaction(function () use ($validated, $producto) {
            // Bloquea el producto para no pisar una venta o compra simultánea.
            $producto = Producto::lockForUpdate()->findOrFail($producto->id);
            $stockAntes = (int) $producto->stockActual;
            $nuevo = (int) $validated['nuevo_stock'];

            if ($nuevo === $stockAntes) {
                return null;
            }

            $producto->stockActual = $nuevo;
            $producto->save();

            MovimientoStock::create([
                'producto_id' => $producto->id,
                'tipo' => 'ajuste',
                'cantidad' => abs($nuevo - $stockAntes),
                'stock_antes' => $stockAntes,
                'stock_despues' => $nuevo,
                'referencia_tipo' => 'ajuste_manual',
                'referencia_id' => $producto->id,
                'observaciones' => 'Ajuste manual: '.$validated['motivo'],
                'registrado_por' => Auth::id(),
            ]);

            return [$stockAntes, $nuevo];
        });

        if (! $resultado) {
            return redirect()->route('productos.edit', $producto->id)
                ->withErrors(['nuevo_stock' => 'El stock ya es '.$producto->stockActual.': no hay nada que ajustar.']);
        }

        return redirect()->route('productos.edit', $producto->id)
            ->with('successMsg', 'Stock ajustado de '.$resultado[0].' a '.$resultado[1].'. El ajuste quedó registrado en el kardex.');
    }

    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'precio_venta1' => 'required|numeric|min:0',
            'precio_venta2' => 'nullable|numeric|min:0',
            'precio_venta3' => 'nullable|numeric|min:0',
            'stockMinimo' => 'required|integer|min:0',
            'cantidad_inicial' => 'required|integer|min:1',
            'proveedor_id' => 'required|exists:proveedores,id',
        ]);

        $producto = Producto::create([
            'nombre' => $validated['nombre'],
            'precio_compra' => 0,
            'precio_venta1' => $validated['precio_venta1'],
            'precio_venta2' => $validated['precio_venta2'] ?? null,
            'precio_venta3' => $validated['precio_venta3'] ?? null,
            'stockActual' => 0,
            'stockMinimo' => $validated['stockMinimo'],
            'proveedor_id' => $validated['proveedor_id'],
            'estado' => 1,
            'registrado_por' => Auth::id(),
        ]);

        return response()->json([
            'id' => $producto->id,
            'nombre' => $producto->nombre,
            'precio_compra' => 0,
            'stockActual' => 0,
        ]);
    }
}
