@extends('layouts.app')

@section('title', 'Auditoría #'.$auditoria->id)

@php
    $formatear = function ($valor) {
        if (is_null($valor)) {
            return '—';
        }
        if (is_bool($valor)) {
            return $valor ? 'Sí' : 'No';
        }
        if (is_array($valor)) {
            return json_encode($valor, JSON_UNESCAPED_UNICODE);
        }

        return (string) $valor;
    };
    $anteriores = $auditoria->valores_anteriores ?? [];
    $nuevos = $auditoria->valores_nuevos ?? [];
@endphp

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-shield-alt"></i>
                    Registro de auditoría #{{ $auditoria->id }}
                </h1>
                <p class="page-subtitle">{{ $auditoria->eventoTexto() }} · {{ $auditoria->moduloTexto() }}</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ url()->previous() === url()->current() ? route('auditoria.index') : url()->previous() }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            {{-- Resumen --}}
            <div class="data-card mb-4" style="padding:1.25rem 1.5rem;">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <span class="filter-label">Fecha</span>
                        {{ $auditoria->created_at?->format('d/m/Y H:i:s') }}
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="filter-label">Usuario</span>
                        {{ $auditoria->usuario->name ?? $auditoria->usuario_nombre ?? 'Anónimo' }}
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="filter-label">Evento</span>
                        <span class="badge-evento evento-{{ $auditoria->evento }}">{{ $auditoria->eventoTexto() }}</span>
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="filter-label">Registro</span>
                        @if($auditoria->auditable_id)
                            {{ $auditoria->moduloTexto() }}
                            @if($url = $auditoria->urlRegistro())
                                <a href="{{ $url }}" class="ref-link">#{{ $auditoria->auditable_id }}</a>
                            @else
                                #{{ $auditoria->auditable_id }}
                            @endif
                        @else
                            —
                        @endif
                    </div>
                    <div class="col-md-3 mb-3">
                        <span class="filter-label">Dirección IP</span>
                        {{ $auditoria->ip_address ?? '—' }}
                    </div>
                    <div class="col-md-9 mb-3">
                        <span class="filter-label">URL</span>
                        <span class="text-break text-muted">{{ $auditoria->url ?? '—' }}</span>
                    </div>
                    <div class="col-12">
                        <span class="filter-label">Navegador</span>
                        <span class="text-break text-muted small">{{ $auditoria->user_agent ?? '—' }}</span>
                    </div>
                </div>
            </div>

            {{-- Cambios --}}
            <div class="data-card mb-4">
                <div class="data-card-header">
                    <h4 class="data-card-title"><i class="fas fa-exchange-alt"></i> Datos registrados</h4>
                </div>
                <div class="table-responsive">
                    <table class="table table-auditoria">
                        <thead>
                            <tr>
                                <th>Campo</th>
                                @if($auditoria->evento !== 'creado')<th>Valor anterior</th>@endif
                                @if($auditoria->evento !== 'eliminado')<th>Valor nuevo</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($campos as $campo)
                            <tr>
                                <td>
                                    <span class="fw-bold">{{ \App\Models\Auditoria::campoTexto($campo) }}</span>
                                    <small class="campo-tecnico">{{ $campo }}</small>
                                </td>
                                @if($auditoria->evento !== 'creado')
                                    <td class="{{ $auditoria->evento === 'actualizado' ? 'valor-anterior' : '' }}">{{ $formatear($anteriores[$campo] ?? null) }}</td>
                                @endif
                                @if($auditoria->evento !== 'eliminado')
                                    <td class="{{ $auditoria->evento === 'actualizado' ? 'valor-nuevo' : '' }}">{{ $formatear($nuevos[$campo] ?? null) }}</td>
                                @endif
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Este evento no registra datos adicionales.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Historial del mismo registro --}}
            @if($historial->count() > 1)
            <div class="data-card">
                <div class="data-card-header">
                    <h4 class="data-card-title"><i class="fas fa-history"></i> Historial de este registro</h4>
                    <small class="text-muted">Últimos {{ $historial->count() }} eventos</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-auditoria">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Usuario</th>
                                <th>Evento</th>
                                <th>Campos</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($historial as $h)
                            <tr class="{{ $h->id === $auditoria->id ? 'fila-actual' : '' }}">
                                <td><span class="id-badge">{{ $h->id }}</span></td>
                                <td class="text-nowrap">{{ $h->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $h->usuario->name ?? $h->usuario_nombre ?? 'Anónimo' }}</td>
                                <td><span class="badge-evento evento-{{ $h->evento }}">{{ $h->eventoTexto() }}</span></td>
                                <td class="campos-cell">
                                    @forelse($h->camposCambiados() as $campo)
                                        <span class="campo-chip">{{ $campo }}</span>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td class="text-center">
                                    @if($h->id !== $auditoria->id)
                                        <a href="{{ route('auditoria.show', $h->id) }}" class="btn-mini btn-ver" title="Ver detalle"><i class="fas fa-eye"></i></a>
                                    @else
                                        <span class="actual-chip">Actual</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

        </div>
    </section>
</div>
</div>

@include('auditoria.partials.estilos')
@endsection
