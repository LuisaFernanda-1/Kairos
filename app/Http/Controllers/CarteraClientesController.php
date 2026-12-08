<?php

namespace App\Http\Controllers;

use App\Http\Requests\FiltroCarteraRequest;
use App\Models\Abono;
use App\Models\CarteraCliente;
use App\Support\ExportadorListado;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class CarteraClientesController extends Controller
{
    public function index(FiltroCarteraRequest $request)
    {
        $filtros = $request->filtros();
        $consulta = CarteraCliente::with(['factura.cliente'])->filtrarListado($filtros);

        if ($formato = $request->exportar()) {
            $carteras = $consulta->orderBy('factura_id')->get();

            return ExportadorListado::responder($formato, 'Cartera de clientes', [
                ['titulo' => 'Factura', 'ancho' => 10], ['titulo' => 'Cliente', 'ancho' => 34],
                ['titulo' => 'Deuda total', 'tipo' => 'dinero', 'ancho' => 14], ['titulo' => 'Abonado', 'tipo' => 'dinero', 'ancho' => 14],
                ['titulo' => 'Saldo', 'tipo' => 'dinero', 'ancho' => 14], ['titulo' => 'Estado', 'ancho' => 12],
                ['titulo' => 'Vencimiento', 'tipo' => 'fecha', 'ancho' => 12],
            ], $carteras->map(fn (CarteraCliente $c) => [
                $c->factura?->numero_formateado ?? '#'.$c->factura_id,
                $c->factura->cliente->nombre ?? '—',
                (float) $c->monto_total,
                (float) $c->totalAbonado(),
                (float) $c->saldo_pendiente,
                $c->estadoTexto(),
                $c->fecha_vencimiento,
                '_anulada' => (bool) $c->anulada,
            ]), $request->resumen(), 'cartera_clientes_'.now()->format('Y-m-d'));
        }

        return view('carteraClientes.index', [
            'cartera_clientes' => $consulta->orderByDesc('factura_id')->paginate(self::POR_PAGINA)->withQueryString(),
            'indicadores' => CarteraCliente::indicadores(),
            'filtros' => $filtros,
        ]);
    }

    public function show(string $id)
    {
        $cartera_cliente = CarteraCliente::with(['factura.cliente', 'abonosHistorial.registrador'])->findOrFail($id);

        return view('carteraClientes.show', compact('cartera_cliente'));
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
                $cartera = CarteraCliente::with('factura')->lockForUpdate()->findOrFail($id);

                // El mismo envío repetido (doble clic, reenvío del formulario) no registra otro abono.
                if (Abono::claveYaUsada($request->clave_envio)) {
                    return null;
                }

                if ($request->monto > $cartera->saldo_pendiente) {
                    throw ValidationException::withMessages(['monto' => 'El monto no puede ser mayor al saldo pendiente ($'.number_format($cartera->saldo_pendiente, 2).')']);
                }

                $fechaPago = Abono::fechaPagoDe($request->fecha_pago);
                if ($error = Abono::fechaPagoInvalida($fechaPago, $cartera->factura?->fecha, 'factura')) {
                    throw ValidationException::withMessages(['fecha_pago' => $error]);
                }

                Abono::create([
                    'carterable_type' => CarteraCliente::class,
                    'carterable_id' => $cartera->id,
                    'monto' => $request->monto,
                    'fecha_pago' => $fechaPago,
                    'metodo_pago' => $request->metodo_pago,
                    'observacion' => $request->observacion,
                    'clave_envio' => $request->clave_envio,
                    'registrado_por' => Auth::id(),
                ]);

                $cartera->saldo_pendiente = max(0, $cartera->saldo_pendiente - $request->monto);
                $cartera->recalcular();

                return $cartera;
            });
        } catch (ValidationException|HttpExceptionInterface|ModelNotFoundException $e) {
            // Errores esperados (monto inválido, registro inexistente): se responden como siempre.
            throw $e;
        } catch (Throwable $e) {
            // La transacción ya hizo rollback: no quedó ni el abono ni el cambio de saldo.
            Log::error('Error al registrar abono en cartera de clientes: '.$e->getMessage(), [
                'cartera_id' => $id,
                'monto' => $request->monto,
                'exception' => $e,
            ]);

            return back()->withInput()
                ->withErrors('No se pudo registrar el abono. Intente de nuevo o contacte al administrador.');
        }

        if (! $cartera) {
            return redirect()->route('carteraClientes.show', $id)
                ->with('successMsg', 'Este abono ya había sido registrado. No se registró de nuevo.');
        }

        $mensaje = $cartera->saldo_pendiente <= 0
            ? '✅ Abono registrado. ¡Factura '.$cartera->factura->numero_formateado.' marcada como PAGADA!'
            : 'Abono de $'.number_format($request->monto, 2).' registrado. Saldo restante: $'.number_format($cartera->saldo_pendiente, 2);

        return redirect()->route('carteraClientes.show', $id)->with('successMsg', $mensaje);
    }

    public function anularAbono(string $id, Abono $abono)
    {
        try {
            // Anulación, saldo y estado se guardan juntos: si algo falla, no queda nada a medias.
            $anulado = DB::transaction(function () use ($id, $abono) {
                $cartera = CarteraCliente::with('factura')->lockForUpdate()->findOrFail($id);

                if ($abono->carterable_type !== CarteraCliente::class || $abono->carterable_id !== $cartera->id) {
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
            Log::error('Error al anular abono en cartera de clientes: '.$e->getMessage(), [
                'cartera_id' => $id,
                'abono_id' => $abono->id,
                'monto' => $abono->monto,
                'exception' => $e,
            ]);

            return back()->withInput()
                ->withErrors('No se pudo anular el abono. Intente de nuevo o contacte al administrador.');
        }

        if (! $anulado) {
            return redirect()->route('carteraClientes.show', $id)
                ->withErrors('Este abono ya estaba anulado.');
        }

        return redirect()->route('carteraClientes.show', $id)
            ->with('successMsg', 'Abono de $'.number_format($abono->monto, 2).' anulado. Estado de la cartera recalculado.');
    }
}
