<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name', 'Kairos') }}</title>

    <!-- Google Font: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/fontawesome-free/css/all.min.css') }}">
    <!-- Ionicons -->
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <!-- Tempusdominus Bootstrap 4 -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/tempusdominus-bootstrap-4/css/tempusdominus-bootstrap-4.min.css') }}">
    <!-- iCheck -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/icheck-bootstrap/icheck-bootstrap.min.css') }}">
    <!-- JQVMap -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/jqvmap/jqvmap.min.css') }}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('backend/dist/css/adminlte.min.css') }}">
    <!-- overlayScrollbars -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/overlayScrollbars/css/OverlayScrollbars.min.css') }}">
    <!-- Daterange picker -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/daterangepicker/daterangepicker.css') }}">
    <!-- summernote -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/summernote/summernote-bs4.min.css') }}">
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') }}">
    <!-- Toggle -->
    <link rel="stylesheet" href="{{ asset('backend/dist/css/toggle.css') }}">
    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('backend/plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    
    <!-- REMOVER VITE TEMPORALMENTE (comentarlo) -->
    {{-- @vite(['resources/sass/app.scss', 'resources/js/app.js']) --}}
    
    <!-- Global Kairos Styles -->
    <style>
        /* ── BASE ── */
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            font-family: 'Inter', sans-serif;
            background: #e8eaed;
            color: #111827;
            overflow-x: clip;   /* evita scroll horizontal sin romper sticky */
        }
        .wrapper { min-height: 100vh; overflow-x: clip; }

        /* ── SIDEBAR: fijo a la izquierda ── */
        .main-sidebar {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            height: 100vh !important;
            width: 250px !important;
            z-index: 1038 !important;
            transition: left .28s ease-in-out;
        }
        body.sidebar-collapse .main-sidebar { left: -250px !important; }

        /* ── TOPBAR: sticky, ocupa el espacio a la derecha del sidebar ── */
        .main-header {
            position: sticky !important;
            top: 0 !important;
            margin-left: 250px !important;
            z-index: 1039 !important;
            transition: margin-left .28s ease-in-out;
        }
        body.sidebar-collapse .main-header { margin-left: 0 !important; }

        /* ── CONTENT + FOOTER ── */
        .content-wrapper {
            margin-left: 250px !important;
            margin-right: 0 !important;
            width: auto !important;          /* se expande hasta el borde derecho */
            min-height: 100vh;
            background: #e8eaed;
            transition: margin-left .28s ease-in-out;
            box-sizing: border-box;
        }
        .main-footer {
            margin-left: 250px !important;
            margin-right: 0 !important;
            transition: margin-left .28s ease-in-out;
        }
        body.sidebar-collapse .content-wrapper,
        body.sidebar-collapse .main-footer {
            margin-left: 0 !important;
            margin-right: 0 !important;
        }

        /* ── MÓVIL ── */
        @media (max-width: 991.98px) {
            .main-sidebar                       { left: -250px !important; }
            .main-header,
            .content-wrapper,
            .main-footer                        { margin-left: 0 !important; }
            body.sidebar-open .main-sidebar     { left: 0 !important; }
        }

        /* ── SCROLLBAR ── */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f0f2f5; }
        ::-webkit-scrollbar-thumb { background: #cfa63b; border-radius: 10px; }

        /* ── GLOBAL CARD ── */
        .page-header-card {
            background: #1a1d23;
            padding: 1.5rem 2rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.25);
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255,255,255,.07);
        }
        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: .3rem;
            letter-spacing: -.3px;
        }
        .page-title i { color: #cfa63b; margin-right: .6rem; }
        .page-subtitle { color: rgba(255,255,255,.45); font-size: .88rem; margin: 0; }

        /* ── HEADER BUTTONS ── */
        .header-actions { display: flex; flex-wrap: wrap; gap: .6rem; justify-content: flex-end; }
        .btn-back {
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15); color: rgba(255,255,255,.8);
            padding: .5rem 1.2rem; border-radius: 10px; font-weight: 600;
            font-size: .83rem; transition: all .2s; display: inline-flex; align-items: center; gap: .4rem;
        }
        .btn-back:hover { background: rgba(255,255,255,.17); color: white; transform: translateX(-2px); text-decoration: none; }
        .btn-primary-custom {
            background: linear-gradient(135deg, #cfa63b, #e0bf6b);
            border: none; color: #1a1d23;
            padding: .5rem 1.2rem; border-radius: 10px; font-weight: 700;
            font-size: .83rem; transition: all .2s; display: inline-flex; align-items: center; gap: .4rem;
            box-shadow: 0 4px 14px rgba(207,166,59,.4);
        }
        .btn-primary-custom:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(207,166,59,.5); color: #1a1d23; text-decoration: none; }
        .btn-anular-header {
            background: rgba(220,38,38,.12); border: 1px solid rgba(248,113,113,.55); color: #fca5a5;
            padding: .5rem 1.2rem; border-radius: 10px; font-weight: 600; cursor: pointer;
            font-size: .83rem; transition: all .2s; display: inline-flex; align-items: center; gap: .4rem;
        }
        .btn-anular-header:hover { background: #dc2626; border-color: #dc2626; color: white; }

        /* ── STAT MINI CARDS ── */
        .stat-card-mini {
            background: white; border-radius: 14px;
            padding: 1.25rem 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,.06), 0 4px 16px rgba(0,0,0,.05);
            display: flex; align-items: center; gap: 1rem;
            transition: all .25s; border-left: 4px solid;
        }
        .stat-card-mini:hover { transform: translateY(-3px); box-shadow: 0 8px 24px rgba(0,0,0,.1); }
        .stat-card-blue   { border-left-color: #6366f1; }
        .stat-card-green  { border-left-color: #10b981; }
        .stat-card-orange { border-left-color: #f43f5e; }
        .stat-card-purple { border-left-color: #8b5cf6; }
        .stat-mini-icon {
            width: 52px; height: 52px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem; flex-shrink: 0;
        }
        .stat-card-blue   .stat-mini-icon { background: rgba(99,102,241,.1);  color: #6366f1; }
        .stat-card-green  .stat-mini-icon { background: rgba(16,185,129,.1);  color: #10b981; }
        .stat-card-orange .stat-mini-icon { background: rgba(244,63,94,.1);   color: #f43f5e; }
        .stat-card-purple .stat-mini-icon { background: rgba(139,92,246,.1);  color: #8b5cf6; }
        .stat-mini-content h3 { font-size: 1.7rem; font-weight: 800; color: #111827; margin: 0; line-height: 1; }
        .stat-mini-content p  { font-size: .8rem; color: #6b7280; margin: .2rem 0 0; font-weight: 500; }

        /* ── DATA TABLE CARD ── */
        .data-card {
            background: white; border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,.08), 0 8px 24px rgba(0,0,0,.06);
            overflow: hidden;
            border: 1px solid rgba(0,0,0,.06);
        }
        .data-card-header {
            padding: 1.1rem 1.5rem;
            border-bottom: 2px solid #f3f4f6;
            display: flex; align-items: center; justify-content: space-between;
            background: #1a1d23;
        }
        .data-card-title { font-size: 1rem; font-weight: 700; color: white; margin: 0; }
        .data-card-title i { color: #cfa63b; margin-right: .4rem; }
        .data-card-body { padding: 0; }
        .card-footer { background: #f9fafb; padding: .9rem 1.5rem; border-top: 1px solid #f3f4f6; }

        /* ── EXPORT BUTTONS ── */
        .table-actions { display: flex; gap: .4rem; justify-content: flex-end; }
        .btn-export {
            background: white; border: 1.5px solid #e5e7eb; color: #374151;
            padding: .4rem .9rem; border-radius: 8px; font-weight: 600;
            font-size: .78rem; transition: all .2s; display: inline-flex; align-items: center; gap: .3rem;
        }
        .btn-export:hover { background: #cfa63b; border-color: #cfa63b; color: white; }

        /* ── TABLE GLOBAL ── */
        .data-card table thead { background: #252830; }
        .data-card table thead th {
            padding: .7rem 1rem; color: rgba(255,255,255,.75);
            font-size: .7rem; font-weight: 600; text-transform: uppercase;
            letter-spacing: .7px; border: none; white-space: nowrap;
        }
        .data-card table thead th i { color: #cfa63b; margin-right: .3rem; }
        .data-card table tbody td {
            padding: .75rem 1rem; vertical-align: middle;
            border-bottom: 1px solid #f3f4f6; font-size: .84rem; color: #374151;
        }
        .data-card table tbody tr { background: white; transition: background .15s; }
        .data-card table tbody tr:hover { background: #fafafa; }
        .data-card table tbody tr:last-child td { border-bottom: none; }

        /* ── BADGES ── */
        .id-badge {
            background: #6366f1; color: white;
            padding: .2rem .55rem; border-radius: 6px; font-weight: 700; font-size: .72rem;
        }

        /* ── ACTION BUTTONS ── */
        .btn-group-modern { display: flex; gap: .3rem; justify-content: center; flex-wrap: nowrap; white-space: nowrap; }
        /* Columna de acciones: ancho fijo según la cantidad de posiciones (--acciones en el <th>). */
        th.col-acciones {
            --acciones: 3;
            width: calc(var(--acciones) * 30px + (var(--acciones) - 1) * .3rem + 1.5rem) !important;
            min-width: calc(var(--acciones) * 30px + (var(--acciones) - 1) * .3rem + 1.5rem);
        }
        .col-acciones { white-space: nowrap; }
        /* Reserva el espacio de una acción que no aplica en la fila, para que las demás queden alineadas. */
        .btn-slot-vacio { visibility: hidden; pointer-events: none; }

        /* ── SALDO PENDIENTE: verde en 0, rojo si queda deuda ── */
        .saldo-cero     { color: #27ae60 !important; }
        .saldo-positivo { color: #e74c3c !important; }
        .saldo-cell { font-weight: 700; font-size: .8rem; white-space: nowrap; }
        .btn-mini {
            width: 30px; height: 30px; border-radius: 7px; border: none;
            display: inline-flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all .2s; color: white; font-size: .72rem; flex-shrink: 0;
        }
        .btn-ver     { background: #3b82f6; }
        .btn-ver:hover     { background: #2563eb; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(59,130,246,.4); color: white; text-decoration: none; }
        .btn-editar  { background: #f59e0b; }
        .btn-editar:hover  { background: #d97706; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(245,158,11,.4); color: white; text-decoration: none; }
        .btn-print   { background: #10b981; }
        .btn-print:hover   { background: #059669; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(16,185,129,.4); color: white; text-decoration: none; }
        .btn-eliminar { background: #ef4444; }
        .btn-eliminar:hover { background: #dc2626; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(239,68,68,.4); }
        /* Abonar / registrar pago: dorado en facturas, compras y ambas carteras. */
        .btn-abonar  { background: linear-gradient(135deg, #cfa63b, #e0bf6b); }
        .btn-abonar:hover  { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(207,166,59,.45); color: white; text-decoration: none; }
        /* Anular (factura, compra o abono): contorno rojo; se rellena al pasar el mouse. */
        .btn-anular  { background: white; color: #dc2626; border: 1.5px solid #fca5a5; }
        .btn-anular:hover  { background: #dc2626; border-color: #dc2626; color: white; transform: translateY(-2px); box-shadow: 0 4px 10px rgba(220,38,38,.35); }

        /* ── ESTADOS DE PAGO: mismos colores en listados, detalles y carteras ── */
        .estado-mini { display: inline-flex; align-items: center; gap: .3rem; padding: .3rem .7rem; border-radius: 20px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .estado-mini-pagado    { background: rgba(39,174,96,.12);  color: #27ae60; border: 1px solid rgba(39,174,96,.3); }
        .estado-mini-parcial   { background: rgba(207,166,59,.12); color: #b8942e; border: 1px solid rgba(207,166,59,.3); }
        .estado-mini-pendiente { background: rgba(231,76,60,.12);  color: #e74c3c; border: 1px solid rgba(231,76,60,.3); }
        .estado-mini-anulada   { background: rgba(120,130,140,.12); color: #6b7280; border: 1px solid rgba(120,130,140,.35); }

        /* ── LISTADOS: encabezados, filtros y badges comunes ── */
        .th-content { display: flex; align-items: center; justify-content: center; gap: .3rem; }
        .th-content i { color: #cfa63b; font-size: .7rem; }
        .filter-bar { display: flex; align-items: flex-end; flex-wrap: wrap; gap: .75rem; padding: .9rem 1.25rem; background: #f8fafc; border-bottom: 1px solid #f3f4f6; }
        .filter-group { display: flex; flex-direction: column; gap: .25rem; }
        .filter-group label { font-size: .72rem; font-weight: 700; color: #6b7280; text-transform: uppercase; letter-spacing: .5px; }
        .filter-group label i { color: #cfa63b; margin-right: .25rem; }
        .filter-input { height: 34px; border: 1.5px solid #e5e7eb; border-radius: 8px; padding: 0 .75rem; font-size: .82rem; color: #374151; background: white; transition: border-color .2s; outline: none; min-width: 130px; }
        .filter-input:focus { border-color: #cfa63b; }
        .btn-filter-clear { height: 34px; padding: 0 .9rem; background: white; border: 1.5px solid #e5e7eb; border-radius: 8px; font-size: .78rem; font-weight: 600; color: #6b7280; cursor: pointer; transition: all .2s; display: flex; align-items: center; gap: .3rem; }
        .btn-filter-apply { height: 34px; padding: 0 .9rem; background: linear-gradient(135deg,#cfa63b,#e0bf6b); border: none; border-radius: 8px; font-size: .78rem; font-weight: 700; color: #1a1d23; cursor: pointer; display: flex; align-items: center; gap: .3rem; }
        .btn-filter-apply:hover { box-shadow: 0 3px 10px rgba(207,166,59,.4); }
        a.btn-filter-clear, a.btn-export { text-decoration: none; }
        .filter-check { display: flex; align-items: center; gap: .35rem; height: 34px; font-size: .8rem; font-weight: 600; color: #374151; }
        .btn-filter-clear:hover { background: #f43f5e; color: white; border-color: #f43f5e; }
        .date-badge { display: inline-flex; align-items: center; gap: .3rem; background: #e3f2fd; color: #1976d2; padding: .3rem .6rem; border-radius: 5px; font-weight: 600; font-size: .75rem; white-space: nowrap; }
        .date-badge i { font-size: .7rem; }
        .total-badge { background: linear-gradient(135deg, #27ae60 0%, #229954 100%); color: white; padding: .3rem .8rem; border-radius: 15px; font-weight: 700; font-size: .8rem; display: inline-block; white-space: nowrap; }

        /* ── ENTRADA ANIMADA DE TARJETAS ── */
        @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
        .stat-card-mini { animation: fadeUp .45s ease backwards; }
        .data-card { animation: fadeUp .45s .15s ease backwards; }

        /* ── EMPTY STATE ── */
        .empty-state { text-align: center; padding: 3rem 1rem; }
        .empty-state i { font-size: 3rem; color: #d1d5db; margin-bottom: 1rem; display: block; }
        .empty-state p { font-size: 1rem; font-weight: 600; color: #374151; margin-bottom: .3rem; }
        .empty-state small { color: #9ca3af; }

        /* ── SECTION TITLE ── */
        .section-title {
            font-weight: 700; color: #1a1d23; margin-bottom: 1.25rem;
            padding-left: .9rem; border-left: 4px solid #cfa63b; font-size: .95rem;
            text-transform: uppercase; letter-spacing: .5px;
        }
        .section-title i { color: #cfa63b; margin-right: .4rem; }

        /* ── ALERTS (msg partial) ── */
        .alert { border-radius: 12px; border: none; font-weight: 500; font-size: .88rem; }
        .alert-success { background: #d1fae5; color: #065f46; }
        .alert-danger  { background: #fee2e2; color: #7f1d1d; }
        .alert-warning { background: #fef3c7; color: #78350f; }

        /* ── DATATABLES GLOBAL ── */
        .dataTables_wrapper { padding: 1rem 1.5rem !important; }
        .dataTables_wrapper .dataTables_length label,
        .dataTables_wrapper .dataTables_filter label {
            display: flex !important; align-items: center !important; gap: .4rem !important;
            font-weight: 600 !important; font-size: .82rem !important; color: #374151 !important; margin-bottom: 0 !important;
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1.5px solid #e5e7eb !important; border-radius: 8px !important;
            padding: .28rem .55rem !important; font-size: .82rem !important;
            background: white !important; color: #374151 !important; box-shadow: none !important; cursor: pointer !important;
        }
        .dataTables_wrapper .dataTables_filter input {
            border: 1.5px solid #e5e7eb !important; border-radius: 8px !important;
            padding: .35rem .75rem !important; font-size: .82rem !important;
            color: #374151 !important; background: white !important;
            box-shadow: none !important; min-width: 200px !important; margin-left: .4rem !important;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #cfa63b !important; outline: none !important;
            box-shadow: 0 0 0 3px rgba(207,166,59,.12) !important;
        }
        .dataTables_wrapper .dataTables_info {
            font-size: .79rem !important; color: #9ca3af !important; padding-top: .7rem !important;
        }
        .dataTables_wrapper .row:first-child { margin-bottom: .6rem !important; }
        .dataTables_wrapper .row:last-child  { margin-top: .4rem !important; }

        /* ── PAGINACIÓN DATATABLES ── */
        .dataTables_wrapper .dataTables_paginate { padding-top: .5rem !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 8px !important;
            padding: .38rem .75rem !important;
            margin: 0 2px !important;
            font-size: .78rem !important;
            font-weight: 600 !important;
            line-height: 1.5 !important;
            border: 1.5px solid #e9ecef !important;
            background: #fff !important;
            color: #4b5563 !important;
            transition: all .15s ease !important;
            box-shadow: 0 1px 2px rgba(0,0,0,.04) !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #1a1d23 !important;
            border-color: #1a1d23 !important;
            color: #cfa63b !important;
            box-shadow: 0 3px 8px rgba(26,29,35,.18) !important;
            transform: translateY(-1px) !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #cfa63b !important;
            border-color: #cfa63b !important;
            color: #fff !important;
            font-weight: 700 !important;
            box-shadow: 0 3px 10px rgba(207,166,59,.35) !important;
            transform: none !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.previous,
        .dataTables_wrapper .dataTables_paginate .paginate_button.next {
            background: #1a1d23 !important;
            border-color: #1a1d23 !important;
            color: #cfa63b !important;
            font-weight: 700 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.previous:hover,
        .dataTables_wrapper .dataTables_paginate .paginate_button.next:hover {
            background: #cfa63b !important;
            border-color: #cfa63b !important;
            color: #1a1d23 !important;
            box-shadow: 0 3px 10px rgba(207,166,59,.3) !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled,
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled:hover {
            background: #f9fafb !important;
            border-color: #f0f0f0 !important;
            color: #d1d5db !important;
            cursor: not-allowed !important;
            box-shadow: none !important;
            transform: none !important;
        }

        /* ── PAGINACIÓN LARAVEL (->links()) ── */
        .pagination { gap: 3px; display: flex; flex-wrap: wrap; align-items: center; margin: 0; padding: 0; list-style: none; }
        .pagination .page-item .page-link {
            border-radius: 8px !important;
            border: 1.5px solid #e9ecef !important;
            background: #fff !important;
            color: #4b5563 !important;
            font-size: .78rem !important;
            font-weight: 600 !important;
            padding: .38rem .78rem !important;
            line-height: 1.5 !important;
            transition: all .15s ease !important;
            box-shadow: 0 1px 2px rgba(0,0,0,.04) !important;
            text-decoration: none !important;
        }
        .pagination .page-item .page-link:hover {
            background: #1a1d23 !important;
            border-color: #1a1d23 !important;
            color: #cfa63b !important;
            box-shadow: 0 3px 8px rgba(26,29,35,.18) !important;
            transform: translateY(-1px) !important;
        }
        .pagination .page-item.active .page-link,
        .pagination .page-item.active .page-link:hover {
            background: #cfa63b !important;
            border-color: #cfa63b !important;
            color: #fff !important;
            font-weight: 700 !important;
            box-shadow: 0 3px 10px rgba(207,166,59,.35) !important;
            transform: none !important;
        }
        .pagination .page-item:first-child .page-link,
        .pagination .page-item:last-child .page-link {
            background: #1a1d23 !important;
            border-color: #1a1d23 !important;
            color: #cfa63b !important;
            font-weight: 700 !important;
        }
        .pagination .page-item:first-child .page-link:hover,
        .pagination .page-item:last-child .page-link:hover {
            background: #cfa63b !important;
            border-color: #cfa63b !important;
            color: #1a1d23 !important;
        }
        .pagination .page-item.disabled .page-link,
        .pagination .page-item.disabled .page-link:hover {
            background: #f9fafb !important;
            border-color: #f0f0f0 !important;
            color: #d1d5db !important;
            cursor: not-allowed !important;
            box-shadow: none !important;
            transform: none !important;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .page-title { font-size: 1.3rem; }
            .header-actions { flex-direction: column; margin-top: .75rem; }
            .header-actions .btn-back,
            .header-actions .btn-primary-custom { width: 100%; justify-content: center; }
            .stat-card-mini { padding: 1rem; }
        }
    </style>
</head>
<body class="hold-transition">
    <div class="wrapper">
        @include('layouts.partial.topbar')
        @include('layouts.partial.sidebar')
        @yield('content')
        @include('layouts.partial.footer')
    </div>

    <!-- SCRIPTS EN ORDEN CORRECTO -->
    <!-- 1. jQuery PRIMERO (solo una vez) -->
    <script src="{{ asset('backend/plugins/jquery/jquery.min.js') }}"></script>
    
    <!-- 2. jQuery UI -->
    <script src="{{ asset('backend/plugins/jquery-ui/jquery-ui.min.js') }}"></script>
    <script>
      $.widget.bridge('uibutton', $.ui.button);
    </script>
    
    <!-- 3. Bootstrap Bundle (incluye Popper.js) -->
    <script src="{{ asset('backend/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    
    <!-- 4. AdminLTE y plugins -->
    {{-- Chart.js lo carga solo el dashboard (v4); aquí se cargaba la v2 de AdminLTE y la sobrescribía. --}}
    <script src="{{ asset('backend/plugins/sparklines/sparkline.js') }}"></script>
    <script src="{{ asset('backend/plugins/jqvmap/jquery.vmap.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/jqvmap/maps/jquery.vmap.usa.js') }}"></script>
    <script src="{{ asset('backend/plugins/jquery-knob/jquery.knob.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/moment/moment.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/daterangepicker/daterangepicker.js') }}"></script>
    <script src="{{ asset('backend/plugins/tempusdominus-bootstrap-4/js/tempusdominus-bootstrap-4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/summernote/summernote-bs4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>
    <script src="{{ asset('backend/dist/js/adminlte.js') }}"></script>

    <!-- 5. DataTables -->
    <script src="{{ asset('backend/plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/jszip/jszip.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/pdfmake/pdfmake.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/pdfmake/vfs_fonts.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-buttons/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-buttons/js/buttons.print.min.js') }}"></script>
    <script src="{{ asset('backend/plugins/datatables-buttons/js/buttons.colVis.min.js') }}"></script>

    <!-- 6. SweetAlert2 -->
    <script src="{{ asset('backend/plugins/sweetalert2/sweetalert2.min.js') }}"></script>

    <!-- 7. Tus scripts personalizados (en orden correcto) -->
    <script src="{{ asset('backend/dist/js/table.js') }}"></script>
    <script src="{{ asset('backend/dist/js/delete-confirm.js') }}"></script>
    <script src="{{ asset('backend/dist/js/statuschange.js') }}?v={{ filemtime(public_path('backend/dist/js/statuschange.js')) }}"></script>
    <script src="{{ asset('backend/dist/js/toggle.js') }}"></script>
    <script src="{{ asset('backend/dist/js/select2.js') }}"></script>
    <script src="{{ asset('backend/dist/js/selectors.js') }}"></script>

    <!-- 8. REMOVER ESTA LÍNEA (está causando 404) -->
    {{-- <script src="{{ asset('js/app.js') }}"></script> --}}

    <script>
    window.KAIROS_PDF_LOGO = null;
    (function () {
        var img = new Image();
        img.onload = function () {
            try {
                var c = document.createElement('canvas');
                c.width  = img.naturalWidth  || img.width;
                c.height = img.naturalHeight || img.height;
                c.getContext('2d').drawImage(img, 0, 0);
                window.KAIROS_PDF_LOGO = c.toDataURL('image/jpeg', 0.88);
            } catch (e) {}
        };
        img.src = '{{ asset("img/logo-kairos-web.jpg") }}';
    })();
    window.kairosLogoBlock = function () {
        return KAIROS_PDF_LOGO
            ? { image: KAIROS_PDF_LOGO, fit: [70, 70] }
            : { text: '' };
    };
    </script>

    <script>
    // Anular un abono (carteras): misma confirmación que al anular facturas y compras.
    $(document).on('submit', 'form.form-anular-abono', function (e) {
        var form = this;
        if (form.dataset.confirmado) return;
        e.preventDefault();
        Swal.fire({
            title: '¿Anular abono de ' + form.dataset.monto + '?',
            text: 'El saldo y el estado de la cartera se recalcularán. Esta acción es permanente.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: '<i class="fas fa-ban mr-1"></i>Anular',
            cancelButtonText: 'Cancelar'
        }).then(function (r) {
            if (r.isConfirmed) {
                form.dataset.confirmado = '1';
                form.submit();
            }
        });
    });
    </script>

    @stack('scripts')

    <script>
    $(document).ready(function () {
        $('[data-widget="pushmenu"]').on('click', function (e) {
            e.preventDefault();
            e.stopPropagation(); // evita que AdminLTE lo maneje también (doble disparo)

            if ($(window).width() >= 992) {
                // ── ESCRITORIO: mostrar/ocultar sidebar ──
                $('body').toggleClass('sidebar-collapse');
            } else {
                // ── MÓVIL: abrir/cerrar sidebar ──
                var isOpen = $('body').hasClass('sidebar-open');

                if (isOpen) {
                    $('body').removeClass('sidebar-open');
                    $('#sb-overlay').remove();
                } else {
                    $('body').addClass('sidebar-open');
                    if (!$('#sb-overlay').length) {
                        $('<div id="sb-overlay"></div>').css({
                            position : 'fixed',
                            top      : 0, left: 0,
                            width    : '100%', height: '100%',
                            zIndex   : 1030,          // por DEBAJO del sidebar (1038)
                            background: 'rgba(0,0,0,.5)'
                        }).appendTo('body').on('click', function () {
                            $('body').removeClass('sidebar-open');
                            $(this).remove();
                        });
                    }
                }
            }
        });
    });
    </script>
    
</body>
</html>