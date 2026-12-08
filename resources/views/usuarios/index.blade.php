@extends('layouts.app')

@section('title', 'Usuarios')

@section('content')
<div class="content-wrapper">
<div style="padding: 1.5rem;">

    {{-- Header --}}
    <div class="page-header-card">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h1 class="page-title"><i class="fas fa-user-shield"></i> Gestión de Usuarios</h1>
                <p class="page-subtitle">Cuentas con acceso al sistema y sus permisos</p>
            </div>
            <div class="col-md-6">
                <div class="header-actions">
                    <a href="{{ route('home') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i><span>Volver</span>
                    </a>
                    <a href="{{ route('usuarios.create') }}" class="btn-primary-custom">
                        <i class="fas fa-user-plus"></i><span>Nuevo Usuario</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.partial.msg')

    {{-- KPI Cards --}}
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-blue">
                <div class="stat-mini-icon"><i class="fas fa-users"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $usuarios->count() }}</h3>
                    <p>Total Usuarios</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-purple">
                <div class="stat-mini-icon"><i class="fas fa-user-shield"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $usuarios->where('rol', \App\Models\User::ROL_ADMIN)->count() }}</h3>
                    <p>Administradores</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-green">
                <div class="stat-mini-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $usuarios->where('activo', true)->count() }}</h3>
                    <p>Activos</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card-mini stat-card-orange">
                <div class="stat-mini-icon"><i class="fas fa-ban"></i></div>
                <div class="stat-mini-content">
                    <h3>{{ $usuarios->where('activo', false)->count() }}</h3>
                    <p>Inactivos</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Data Table --}}
    <div class="data-card">
        <div class="data-card-header">
            <h4 class="data-card-title"><i class="fas fa-list"></i> Listado de Usuarios</h4>
        </div>

        <div class="data-card-body">
            <div class="table-responsive">
                <table id="tablaUsuarios" class="table w-100">
                    <thead>
                        <tr>
                            <th style="width:5%;"><div class="th-content"><i class="fas fa-hashtag"></i><span>ID</span></div></th>
                            <th style="width:25%;"><div class="th-content"><i class="fas fa-user"></i><span>Nombre</span></div></th>
                            <th style="width:25%;"><div class="th-content"><i class="fas fa-envelope"></i><span>Correo</span></div></th>
                            <th style="width:14%;"><div class="th-content"><i class="fas fa-user-tag"></i><span>Rol</span></div></th>
                            <th style="width:12%;"><div class="th-content"><i class="fas fa-calendar"></i><span>Creado</span></div></th>
                            <th style="width:11%;"><div class="th-content"><i class="fas fa-toggle-on"></i><span>Estado</span></div></th>
                            <th class="col-acciones" style="--acciones:2;"><div class="th-content"><i class="fas fa-cogs"></i><span>Acciones</span></div></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($usuarios as $usuario)
                        @php $esYo = $usuario->is(auth()->user()); @endphp
                        <tr>
                            <td class="text-center"><span class="id-badge">{{ $usuario->id }}</span></td>
                            <td>
                                <div class="usuario-cell">
                                    <i class="fas fa-user-circle"></i>
                                    <span title="{{ $usuario->name }}">{{ Str::limit($usuario->name, 30) }}</span>
                                    @if($esYo)<span class="badge-yo">Tú</span>@endif
                                </div>
                            </td>
                            <td><span class="email-text" title="{{ $usuario->email }}">{{ $usuario->email }}</span></td>
                            <td class="text-center">
                                <span class="badge-rol {{ $usuario->esAdmin() ? 'rol-admin' : 'rol-usuario' }}">
                                    <i class="fas {{ $usuario->esAdmin() ? 'fa-user-shield' : 'fa-user' }}"></i>
                                    {{ \App\Models\User::ROLES[$usuario->rol] ?? $usuario->rol }}
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="date-badge">
                                    <i class="fas fa-calendar-day"></i>
                                    {{ $usuario->created_at?->format('d/m/Y') ?? '—' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <input data-type="usuario"
                                       data-url="{{ route('cambioestadousuario') }}"
                                       data-id="{{ $usuario->id }}"
                                       class="toggle-class"
                                       type="checkbox"
                                       data-onstyle="success"
                                       data-offstyle="danger"
                                       data-on="Activo"
                                       data-off="Inactivo"
                                       data-size="xs"
                                       {{ $usuario->activo ? 'checked' : '' }}
                                       {{ $esYo ? 'disabled' : '' }}>
                            </td>
                            <td class="text-center col-acciones">
                                <div class="btn-group-modern">
                                    <a href="{{ route('usuarios.edit', $usuario) }}"
                                       class="btn-mini btn-editar"
                                       title="Editar"
                                       data-toggle="tooltip">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="{{ route('auditoria.index', ['modulo' => \App\Models\User::class, 'registro_id' => $usuario->id]) }}"
                                       class="btn-mini btn-ver"
                                       title="Historial de cambios"
                                       data-toggle="tooltip">
                                        <i class="fas fa-history"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer">
            <small class="text-muted">
                <i class="fas fa-info-circle mr-1"></i>
                Los usuarios no se eliminan para conservar el historial de lo que registraron. Desactívelos para quitarles el acceso.
            </small>
        </div>
    </div>

</div>
</div>

<style>
.usuario-cell { display:flex; align-items:center; gap:0.4rem; overflow:hidden; }
.usuario-cell i { color:#cfa63b; font-size:1rem; flex-shrink:0; }
.usuario-cell span:not(.badge-yo) { font-weight:600; color:#2c3e50; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.badge-yo { background:#1a1d23; color:#e0bf6b; font-size:.65rem; font-weight:700; padding:.1rem .45rem; border-radius:10px; flex-shrink:0; }
.email-text { color:#6c757d; font-size:0.8rem; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.badge-rol { display:inline-flex; align-items:center; gap:.3rem; padding:.3rem .7rem; border-radius:20px; font-size:.75rem; font-weight:700; }
.rol-admin   { background:rgba(207,166,59,.15); color:#a16207; }
.rol-usuario { background:#f3f4f6; color:#4b5563; }
.date-badge { display:inline-flex; align-items:center; gap:0.3rem; background:#e3f2fd; color:#1976d2; padding:0.3rem 0.6rem; border-radius:5px; font-weight:600; font-size:0.75rem; }
.date-badge i { font-size:0.7rem; }
.th-content { display:flex; align-items:center; justify-content:center; gap:0.3rem; }
.th-content i { color:#cfa63b; font-size:0.7rem; }
</style>
@endsection

@push('scripts')
<script>
$(document).ready(function () {
    $('[data-toggle="tooltip"]').tooltip();

    if ($.fn.DataTable.isDataTable('#tablaUsuarios')) {
        $('#tablaUsuarios').DataTable().destroy();
    }

    $('#tablaUsuarios').DataTable({
        responsive: false,
        lengthChange: true,
        autoWidth: false,
        pageLength: 25,
        order: [[1, 'asc']],
        columnDefs: [{ orderable: false, targets: [5, 6] }],
        language: {
            sLengthMenu: "Mostrar _MENU_ registros",
            sSearch: "", sSearchPlaceholder: "Buscar...",
            sZeroRecords: "No se encontraron resultados",
            sEmptyTable: "Sin datos disponibles",
            sInfo: "_START_ – _END_ de _TOTAL_ registros",
            sInfoEmpty: "0 registros",
            sInfoFiltered: "(filtrado de _MAX_)",
            oPaginate: {
                sFirst: '<i class="fas fa-angle-double-left"></i>',
                sPrevious: '<i class="fas fa-angle-left"></i>',
                sNext: '<i class="fas fa-angle-right"></i>',
                sLast: '<i class="fas fa-angle-double-right"></i>'
            }
        },
        drawCallback: function () {
            $('#tablaUsuarios .toggle-class').each(function () {
                if (!$(this).data('bs.toggle')) { $(this).bootstrapToggle(); }
            });
        }
    });
});
</script>
@endpush
