<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Http\Request;

class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $request->validate([
            'user_id' => 'nullable|integer',
            'evento' => 'nullable|in:'.implode(',', array_keys(Auditoria::EVENTOS)),
            'modulo' => 'nullable|in:sesion,'.implode(',', array_keys(Auditoria::MODULOS)),
            'registro_id' => 'nullable|integer',
            'fecha_desde' => 'nullable|date',
            'fecha_hasta' => 'nullable|date',
        ]);

        $query = Auditoria::with('usuario:id,name')->latest('id');

        if (! empty($filtros['user_id'])) {
            $query->where('user_id', $filtros['user_id']);
        }

        if (! empty($filtros['evento'])) {
            $query->where('evento', $filtros['evento']);
        }

        if (! empty($filtros['modulo'])) {
            $filtros['modulo'] === 'sesion'
                ? $query->whereNull('auditable_type')
                : $query->where('auditable_type', $filtros['modulo']);
        }

        if (! empty($filtros['registro_id'])) {
            $query->where('auditable_id', $filtros['registro_id']);
        }

        if (! empty($filtros['fecha_desde'])) {
            $query->whereDate('created_at', '>=', $filtros['fecha_desde']);
        }

        if (! empty($filtros['fecha_hasta'])) {
            $query->whereDate('created_at', '<=', $filtros['fecha_hasta']);
        }

        $auditorias = $query->paginate(50)->withQueryString();
        $usuarios = User::orderBy('name')->get(['id', 'name']);

        return view('auditoria.index', compact('auditorias', 'usuarios'));
    }

    public function show(Auditoria $auditoria)
    {
        $auditoria->load('usuario:id,name');

        // Historial completo del mismo registro para dar contexto.
        $historial = $auditoria->auditable_type
            ? Auditoria::with('usuario:id,name')
                ->where('auditable_type', $auditoria->auditable_type)
                ->where('auditable_id', $auditoria->auditable_id)
                ->latest('id')
                ->limit(50)
                ->get()
            : collect();

        $campos = array_unique(array_merge(
            array_keys($auditoria->valores_anteriores ?? []),
            array_keys($auditoria->valores_nuevos ?? []),
        ));

        return view('auditoria.show', compact('auditoria', 'historial', 'campos'));
    }
}
