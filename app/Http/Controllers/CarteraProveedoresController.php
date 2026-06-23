<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CarteraProveedor;
use App\Models\Abono;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\QueryException;

class CarteraProveedoresController extends Controller {

    public function index() {
        $cartera_proveedores = CarteraProveedor::with(['compra.proveedor', 'abonos'])->get();
        return view('carteraProveedores.index', compact('cartera_proveedores'));
    }

    public function show(string $id) {
        $carteraProveedor = CarteraProveedor::with(['compra.proveedor', 'abonos.registrador'])->findOrFail($id);
        return view('carteraProveedores.show', compact('carteraProveedor'));
    }

    public function registrarAbono(Request $request, string $id) {
        $request->validate([
            'monto'       => 'required|numeric|min:0.01',
            'metodo_pago' => 'required|in:efectivo,transferencia,cheque,tarjeta',
            'observacion' => 'nullable|string|max:500',
        ]);

        $cartera = CarteraProveedor::with('compra')->findOrFail($id);

        if ($request->monto > $cartera->saldo_pendiente) {
            return back()->withErrors(['monto' => 'El monto no puede ser mayor al saldo pendiente ($' . number_format($cartera->saldo_pendiente, 2) . ')']);
        }

        Abono::create([
            'carterable_type' => CarteraProveedor::class,
            'carterable_id'   => $cartera->id,
            'monto'           => $request->monto,
            'metodo_pago'     => $request->metodo_pago,
            'observacion'     => $request->observacion,
            'registrado_por'  => Auth::id(),
        ]);

        $cartera->saldo_pendiente -= $request->monto;

        if ($cartera->saldo_pendiente <= 0) {
            $cartera->saldo_pendiente = 0;
            $cartera->estado = false;

            // ✅ Compra pasa a Pagado
            if ($cartera->compra) {
                $cartera->compra->estado = 1;
                $cartera->compra->save();
            }
        }

        $cartera->save();

        $mensaje = $cartera->saldo_pendiente <= 0
            ? '✅ Abono registrado. ¡Compra #' . $cartera->compra_id . ' marcada como PAGADA!'
            : 'Abono de $' . number_format($request->monto, 2) . ' registrado. Saldo restante: $' . number_format($cartera->saldo_pendiente, 2);

        return redirect()->route('carteraProveedores.show', $id)->with('successMsg', $mensaje);
    }

    public function destroy(CarteraProveedor $carteraProveedor) {
        try {
            $carteraProveedor->abonos()->delete();
            $carteraProveedor->delete();
            return redirect()->route('carteraProveedores.index')->with('successMsg', 'Registro eliminado exitosamente.');
        } catch (QueryException $e) {
            Log::error('Error al eliminar cartera proveedor: ' . $e->getMessage());
            return redirect()->route('carteraProveedores.index')->withErrors('Tiene información relacionada. Comuníquese con el Administrador.');
        }
    }

    public function cambioestadocarteraproveedor(Request $request) {
        $cartera = CarteraProveedor::find($request->id);
        $cartera->estado = $request->estado;
        $cartera->save();
    }
}
