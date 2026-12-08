<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroCarteraRequest;
use App\Models\Abono;
use App\Models\CarteraProveedor;
use App\Support\ExportadorListado;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CarteraProveedoresController extends Controller
{
    public function index(FiltroCarteraRequest $request)
    {
        $filtros = $request->filtros();
        $consulta = CarteraProveedor::with(['compra.proveedor'])->filtrarListado($filtros);

        if ($formato = $request->exportar()) {
            $carteras = $consulta->orderBy('compra_id')->get();

            return ExportadorListado::responder($formato, 'Cartera de proveedores', [
                ['titulo' => 'Compra', 'ancho' => 10], ['titulo' => 'Proveedor', 'ancho' => 34],
                ['titulo' => 'Deuda total', 'tipo' => 'dinero', 'ancho' => 14], ['titulo' => 'Abonado', 'tipo' => 'dinero', 'ancho' => 14],
                ['titulo' => 'Saldo', 'tipo' => 'dinero', 'ancho' => 14], ['titulo' => 'Estado', 'ancho' => 12],
                ['titulo' => 'Vencimiento', 'tipo' => 'fecha', 'ancho' => 12],
            ], $carteras->map(fn (CarteraProveedor $c) => [
                $c->compra?->numero_formateado ?? '#'.$c->compra_id,
                $c->compra->proveedor->nombre ?? '—',
                (float) $c->monto_total,
                (float) $c->totalAbonado(),
                (float) $c->saldo_pendiente,
                $c->estadoTexto(),
                $c->fecha_vencimiento,
                '_anulada' => (bool) $c->anulada,
            ]), $request->resumen(), 'cartera_proveedores_'.now()->format('Y-m-d'));
        }

        return view('carteraProveedores.index', [
            'cartera_proveedores' => $consulta->orderByDesc('compra_id')->paginate(self::POR_PAGINA)->withQueryString(),
            'indicadores' => CarteraProveedor::indicadores(),
            'filtros' => $filtros,
        ]);
    }

    public function show(string $id)
    {
        $carteraProveedor = CarteraProveedor::with(['compra.proveedor', 'abonosHistorial.registrador', 'abonosHistorial.anuladoPor'])->findOrFail($id);

        return view('carteraProveedores.show', compact('carteraProveedor'));
    }

    public function registrarAbono(Request $request, string $id)
    {
        $request->validate([
            'monto' => 'required|numeric|min:0.01',
            'metodo_pago' => 'required|in:efectivo,transferencia,cheque,tarjeta',
            'observacion' => 'nullable|string|max:500',
            'clave_envio' => 'nullable|string|max:64',
            'fecha_pago' => Abono::REGLA_FECHA_PAGO,
        ], ['fecha_pago.before_or_equal' => 'La fecha del pago no puede ser futura.']);

        try {
            // Abono, saldo y estado se guardan juntos: si algo falla, no queda nada a medias.
            $cartera = DB::transaction(function () use ($request, $id) {
                // Bloquea la fila para que dos abonos simultáneos no partan del mismo saldo.
                $cartera = CarteraProveedor::with('compra')->lockForUpdate()->findOrFail($id);

                // El mismo envío repetido (doble clic, reenvío del formulario) no registra otro abono.
                if (Abono::claveYaUsada($request->clave_envio)) {
                    return null;
                }

                if ($request->monto > $cartera->saldo_pendiente) {
                    throw ValidationException::withMessages(['monto' => 'El monto no puede ser mayor al saldo pendiente ($'.number_format($cartera->saldo_pendiente, 2).')']);
                }

                $fechaPago = Abono::fechaPagoDe($request->fecha_pago);
                if ($error = Abono::fechaPagoInvalida($fechaPago, $cartera->compra?->fecha_compra, 'compra')) {
                    throw ValidationException::withMessages(['fecha_pago' => $error]);
                }

                Abono::create([
                    'carterable_type' => CarteraProveedor::class,
                    'carterable_id' => $cartera->id,
                    'monto' => $request->monto,
                    'fecha_pago' => $fechaPago,
                    'metodo_pago' => $request->metodo_pago,
                    'observacion' => $request->observacion,
                    'clave_envio' => $request->clave_envio,
                    'registrado_por' => Auth::id(),
                ]);

                $cartera->saldo_pendiente = max(0, $cartera->saldo_pendiente - $request->monto);

                // Sincroniza estado de la cartera y de la compra según el saldo.
                $cartera->recalcular();

                return $cartera;
            });
        } catch (ValidationException|HttpExceptionInterface|ModelNotFoundException $e) {
            // Errores esperados (monto inválido, registro inexistente): se responden como siempre.
            throw $e;
        } catch (Throwable $e) {
            // La transacción ya hizo rollback: no quedó ni el abono ni el cambio de saldo.
            Log::error('Error al registrar abono en cartera de proveedores: '.$e->getMessage(), [
                'cartera_id' => $id,
                'monto' => $request->monto,
                'exception' => $e,
            ]);

            return back()->withInput()
                ->withErrors('No se pudo registrar el abono. Intente de nuevo o contacte al administrador.');
        }

        if (! $cartera) {
            return redirect()->route('carteraProveedores.show', $id)
                ->with('successMsg', 'Este abono ya había sido registrado. No se registró de nuevo.');
        }

        $mensaje = $cartera->saldo_pendiente <= 0
            ? '✅ Abono registrado. ¡Compra #'.$cartera->compra_id.' marcada como PAGADA!'
            : 'Abono de $'.number_format($request->monto, 2).' registrado. Saldo restante: $'.number_format($cartera->saldo_pendiente, 2);

        return redirect()->route('carteraProveedores.show', $id)->with('successMsg', $mensaje);
    }

    public function anularAbono(string $id, Abono $abono)
    {
        try {
            // Anulación, saldo y estado se guardan juntos: si algo falla, no queda nada a medias.
            $anulado = DB::transaction(function () use ($id, $abono) {
                $cartera = CarteraProveedor::with('compra')->lockForUpdate()->findOrFail($id);

                if ($abono->carterable_type !== CarteraProveedor::class || $abono->carterable_id !== $cartera->id) {
                    abort(404);
                }

                // Se relee bloqueado para que dos anulaciones simultáneas no sumen el saldo dos veces.
                $abono = Abono::lockForUpdate()->findOrFail($abono->id);

                if ($abono->anulado) {
                    return false;
                }

                $abono->anulado = true;
                $abono->anulado_por = Auth::id();
                $abono->anulado_en = now();
                $abono->save();

                $cartera->saldo_pendiente = $cartera->saldo_pendiente + $abono->monto;
                $cartera->recalcular();

                return true;
            });
        } catch (ValidationException|HttpExceptionInterface|ModelNotFoundException $e) {
            // Errores esperados (monto inválido, registro inexistente): se responden como siempre.
            throw $e;
        } catch (Throwable $e) {
            // La transacción ya hizo rollback: no quedó ni el abono ni el cambio de saldo.
            Log::error('Error al anular abono en cartera de proveedores: '.$e->getMessage(), [
                'cartera_id' => $id,
                'abono_id' => $abono->id,
                'monto' => $abono->monto,
                'exception' => $e,
            ]);

            return back()->withInput()
                ->withErrors('No se pudo anular el abono. Intente de nuevo o contacte al administrador.');
        }

        if (! $anulado) {
            return redirect()->route('carteraProveedores.show', $id)
                ->withErrors('Este abono ya estaba anulado.');
        }

        return redirect()->route('carteraProveedores.show', $id)
            ->with('successMsg', 'Abono de $'.number_format($abono->monto, 2).' anulado. Estado de la cartera recalculado.');
    }

    public function cambioestadocarteraproveedor(Request $request)
    {
        // estado: 1 = pendiente, 0 = pagada (ver CarteraProveedor::recalcularEstado).
        $validated = $request->validate([
            'id' => 'required|integer|exists:cartera_proveedores,id',
            'estado' => 'required|in:0,1',
        ]);

        $cartera = CarteraProveedor::findOrFail($validated['id']);
        $marcarPendiente = (int) $validated['estado'] === 1;
        $saldo = (float) $cartera->saldo_pendiente;

        // El estado siempre se deriva del saldo: solo se acepta el que corresponde.
        if (! $marcarPendiente && $saldo > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede marcar como pagada: la cartera tiene un saldo pendiente de $'
                    .number_format($saldo, 2).'. Registre los abonos correspondientes.',
            ], 422);
        }

        if ($marcarPendiente && $saldo <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede marcar como pendiente: la cartera no tiene saldo pendiente. '
                    .'Si un abono se registró por error, anúlelo desde el detalle de la cartera.',
            ], 422);
        }

        $cartera->recalcularEstado();

        return response()->json(['success' => true, 'message' => 'Estado actualizado correctamente.']);
    }
}
