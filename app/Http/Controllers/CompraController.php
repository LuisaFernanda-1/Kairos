<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\Proveedor;
use App\Models\Producto;
use App\Models\CarteraProveedor;
use App\Models\MovimientoStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class CompraController extends Controller
{
    public function index()
    {
        $compras = Compra::with(['proveedor', 'detallesCompra.producto'])->get();
        return view('compras.index', compact('compras'));
    }

    public function create()
    {
        $proveedores = Proveedor::where('estado', 1)->select('id', 'nombre')->orderBy('nombre')->get();
        $productos   = Producto::where('estado', 1)
                        ->select('id', 'nombre', 'precio_compra', 'proveedor_id', 'stockActual')
                        ->orderBy('nombre')
                        ->get();

        return view('compras.create', compact('proveedores', 'productos'));
    }

    public function store(Request $request)
    {
        DB::beginTransaction();

        try {
            $validated = $request->validate([
                'proveedor_id'               => 'required|exists:proveedores,id',
                'fecha_compra'               => 'required|date|before_or_equal:today',
                'detalles'                   => 'required|array|min:1',
                'detalles.*.producto_id'     => 'required|exists:productos,id',
                'detalles.*.cantidad'        => 'required|numeric|min:1',
                'detalles.*.precio_unitario' => 'required|numeric|min:0',
            ]);

            // Calcular total server-side
            $totalCompra = collect($validated['detalles'])->sum(fn($d) => $d['cantidad'] * $d['precio_unitario']);

            $compra = Compra::create([
                'proveedor_id'   => $request->proveedor_id,
                'fecha_compra'   => $request->fecha_compra,
                'total_compra'   => $totalCompra,
                'estado'         => 1,
                'registrado_por' => auth()->id(),
            ]);

            foreach ($validated['detalles'] as $detalle) {
                $compra->detallesCompra()->create([
                    'producto_id'    => $detalle['producto_id'],
                    'cantidad'       => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                    'subtotal'       => $detalle['cantidad'] * $detalle['precio_unitario'],
                ]);

                $producto   = Producto::find($detalle['producto_id']);
                $stockAntes = $producto->stockActual;
                $producto->stockActual  += $detalle['cantidad'];
                $producto->precio_compra = $detalle['precio_unitario'];
                $producto->save();

                MovimientoStock::create([
                    'producto_id'     => $producto->id,
                    'tipo'            => 'entrada',
                    'cantidad'        => $detalle['cantidad'],
                    'stock_antes'     => $stockAntes,
                    'stock_despues'   => $producto->stockActual,
                    'referencia_tipo' => 'compra',
                    'referencia_id'   => $compra->id,
                    'registrado_por'  => auth()->id(),
                ]);
            }

            // Bug fix: monto_total ahora se asigna correctamente
            CarteraProveedor::create([
                'compra_id'        => $compra->id,
                'monto_total'      => $totalCompra,
                'saldo_pendiente'  => $totalCompra,
                'estado'           => true,
                'fecha_vencimiento'=> \Carbon\Carbon::parse($request->fecha_compra)->addDays(30),
            ]);

            DB::commit();

            return redirect()->route('compras.index')
                ->with('success', 'Compra #' . $compra->id . ' registrada. Total: $' . number_format($totalCompra, 0, ',', '.'));

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return redirect()->back()->withErrors($e->validator)->withInput();

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error al registrar compra: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Error al registrar la compra: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(Compra $compra)
    {
        $compra->load(['proveedor', 'detallesCompra.producto', 'carteraProveedor', 'usuario']);
        return view('compras.show', compact('compra'));
    }

    public function destroy(Compra $compra)
    {
        try {
            $compra->delete();
            return redirect()->route('compras.index')->with('successMsg', 'El registro se eliminó exitosamente');
        } catch (QueryException $e) {
            Log::error('Error al eliminar la compra: ' . $e->getMessage());
            return redirect()->route('compras.index')->withErrors('El registro tiene información relacionada. Comuníquese con el Administrador');
        } catch (\Exception $e) {
            Log::error('Error inesperado al eliminar la compra: ' . $e->getMessage());
            return redirect()->route('compras.index')->withErrors('Error inesperado al eliminar. Comuníquese con el Administrador');
        }
    }

    public function cambioestadocompra(Request $request)
    {
        $compra = Compra::find($request->id);
        $compra->estado = $request->estado;
        $compra->save();
    }

    public function generatePDF($id)
    {
        $compra = Compra::with(['proveedor', 'detallesCompra.producto'])->findOrFail($id);
        $pdf = Pdf::loadView('compras.pdf', compact('compra'))->setPaper('letter');
        return $pdf->stream('compra_' . $compra->id . '.pdf');
    }

    public function productosPorProveedor($proveedorId)
    {
        $productos = Producto::where('proveedor_id', $proveedorId)
            ->where('estado', 1)
            ->select('id', 'nombre', 'precio_compra', 'stockActual')
            ->orderBy('nombre')
            ->get();
        return response()->json($productos);
    }
}
