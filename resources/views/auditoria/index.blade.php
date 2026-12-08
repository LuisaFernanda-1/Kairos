@extends('layouts.app')

@section('title', 'Auditoría')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title">
                    <i class="fas fa-shield-alt"></i>
                    Auditoría del Sistema
                </h1>
                <p class="page-subtitle">Quién hizo qué cambio, cuándo y desde dónde</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            {{-- Filtros --}}
            <div class="data-card mb-4" style="padding:1.25rem 1.5rem;border-radius:14px;">
                <form method="GET" action="{{ route('auditoria.index') }}" class="row align-items-end">
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Usuario</label>
                        <select name="user_id" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            @foreach($usuarios as $u)
                                <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Módulo</label>
                        <select name="modulo" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            <option value="sesion" {{ request('modulo') === 'sesion' ? 'selected' : '' }}>Sesión</option>
                            @foreach(\App\Models\Auditoria::MODULOS as $clase => $nombre)
                                <option value="{{ $clase }}" {{ request('modulo') === $clase ? 'selected' : '' }}>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Evento</label>
                        <select name="evento" class="form-control form-control-sm">
                            <option value="">Todos</option>
                            @foreach(\App\Models\Auditoria::EVENTOS as $clave => $nombre)
                                <option value="{{ $clave }}" {{ request('evento') === $clave ? 'selected' : '' }}>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="filter-label">ID reg.</label>
                        <input type="number" name="registro_id" min="1" class="form-control form-control-sm" value="{{ request('registro_id') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Desde</label>
                        <input type="date" name="fecha_desde" class="form-control form-control-sm" value="{{ request('fecha_desde') }}">
                    </div>
                    <div class="col-md-2 mb-3">
                        <label class="filter-label">Hasta</label>
                        <input type="date" name="fecha_hasta" class="form-control form-control-sm" value="{{ request('fecha_hasta') }}">
                    </div>
                    <div class="col-md-1 mb-3 d-flex gap-2">
                        <button type="submit" class="btn btn-filtrar btn-sm" title="Filtrar"><i class="fas fa-search"></i></button>
                        <a href="{{ route('auditoria.index') }}" class="btn btn-limpiar btn-sm" title="Limpiar"><i class="fas fa-times"></i></a>
                    </div>
                </form>
            </div>

            {{-- Tabla --}}
            <div class="data-card">
                <div class="data-card-header">
                    <h4 class="data-card-title">
                        <i class="fas fa-list"></i> Registros de auditoría
                    </h4>
                    <small class="text-muted">{{ $auditorias->total() }} registros</small>
                </div>
                <div class="table-responsive">
                    <table class="table table-auditoria">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Usuario</th>
                                <th>Evento</th>
                                <th>Módulo</th>
                                <th>Registro</th>
                                <th>Campos</th>
                                <th>IP</th>
                                <th class="text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($auditorias as $a)
                            <tr>
                                <td><span class="id-badge">{{ $a->id }}</span></td>
                                <td class="text-nowrap">{{ $a->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>{{ $a->usuario->name ?? $a->usuario_nombre ?? 'Anónimo' }}</td>
                                <td><span class="badge-evento evento-{{ $a->evento }}">{{ $a->eventoTexto() }}</span></td>
                                <td>{{ $a->moduloTexto() }}</td>
                                <td>
                                    @if($a->auditable_id)
                                        @if($url = $a->urlRegistro())
                                            <a href="{{ $url }}" class="ref-link">#{{ $a->auditable_id }}</a>
                                        @else
                                            #{{ $a->auditable_id }}
                                        @endif
                                    @elseif(isset($a->valores_nuevos['email']))
                                        <span class="text-muted">{{ $a->valores_nuevos['email'] }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="campos-cell">
                                    @forelse($a->camposCambiados() as $campo)
                                        <span class="campo-chip">{{ $campo }}</span>
                                    @empty
                                        <span class="text-muted">—</span>
                                    @endforelse
                                </td>
                                <td class="text-nowrap text-muted">{{ $a->ip_address ?? '—' }}</td>
                                <td class="text-center">
                                    <a href="{{ route('auditoria.show', $a->id) }}" class="btn-mini btn-ver" title="Ver detalle" data-toggle="tooltip">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <div class="empty-state">
                                        <i class="fas fa-shield-alt"></i>
                                        <p>No hay registros de auditoría</p>
                                        <small>Los cambios en el sistema se registrarán aquí automáticamente</small>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    {{ $auditorias->links() }}
                </div>
            </div>

        </div>
    </section>
</div>
</div>

@include('auditoria.partials.estilos')
@endsection
