@php
  $stockBajoCount = \App\Models\Producto::where('estado', 1)->whereColumn('stockActual', '<=', 'stockMinimo')->count();
  $stockBajoList  = \App\Models\Producto::where('estado', 1)->whereColumn('stockActual', '<=', 'stockMinimo')->orderBy('stockActual')->limit(5)->get();
  $totalNotif = $stockBajoCount;
@endphp

<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-custom">

  <!-- Left: Toggle + Breadcrumb -->
  <ul class="navbar-nav">
    <li class="nav-item">
      <a class="nav-link menu-toggle" data-widget="pushmenu" href="#" role="button">
        <i class="fas fa-bars"></i>
      </a>
    </li>
    <li class="nav-item d-none d-sm-inline-block">
      <div class="breadcrumb-nav">
        <a href="{{ route('home') }}" title="Inicio"><i class="fas fa-home breadcrumb-home"></i></a>
        <span class="breadcrumb-sep">/</span>
        <span class="breadcrumb-current">@yield('title', 'Dashboard')</span>
      </div>
    </li>
  </ul>

  <!-- Center (flex-grow para ocupar espacio medio) -->
  <div class="navbar-brand-center d-none d-md-flex">
    <div class="brand-dot"></div>
    <span class="brand-name">Kairos</span>
    <div class="brand-dot"></div>
  </div>

  <!-- Right -->
  <ul class="navbar-nav nav-right align-items-center" style="gap: 0.25rem;">

    <!-- Notificaciones -->
    <li class="nav-item dropdown">
      <a class="nav-link icon-btn" data-toggle="dropdown" href="#" title="Notificaciones">
        <i class="fas fa-bell"></i>
        @if($totalNotif > 0)
          <span class="icon-badge">{{ $totalNotif }}</span>
        @endif
      </a>
      <div class="dropdown-menu dropdown-menu-right kairos-dropdown" style="min-width: 340px;">
        <div class="dropdown-header-custom">
          <span>Notificaciones</span>
          @if($totalNotif > 0)
            <span class="badge-count badge-danger-notif">{{ $totalNotif }} alerta{{ $totalNotif > 1 ? 's' : '' }}</span>
          @else
            <span class="badge-count">Sin alertas</span>
          @endif
        </div>

        @if($stockBajoCount > 0)
          <div class="notif-section-label">
            <i class="fas fa-exclamation-triangle mr-1" style="color:#e74c3c;"></i>
            Stock bajo ({{ $stockBajoCount }} producto{{ $stockBajoCount > 1 ? 's' : '' }})
          </div>
          @foreach($stockBajoList as $sp)
          <a href="{{ route('productos.show', $sp->id) }}" class="notif-item notif-item-link">
            <div class="notif-icon-wrap" style="background: rgba(231,76,60,0.12); color: #e74c3c;">
              <i class="fas fa-box"></i>
            </div>
            <div class="notif-body">
              <span class="notif-text">{{ Str::limit($sp->nombre, 28) }}</span>
              <span class="notif-time">
                <span style="color:#e74c3c; font-weight:700;">Stock: {{ $sp->stockActual }}</span>
                &nbsp;/ Mín: {{ $sp->stockMinimo }}
              </span>
            </div>
          </a>
          @endforeach
        @else
          <div class="notif-item">
            <div class="notif-icon-wrap" style="background: rgba(39,174,96,0.12); color: #27ae60;">
              <i class="fas fa-check-circle"></i>
            </div>
            <div class="notif-body">
              <span class="notif-text">Todos los productos tienen stock suficiente</span>
              <span class="notif-time"><i class="far fa-clock"></i> En tiempo real</span>
            </div>
          </div>
        @endif

        <div class="dropdown-footer-custom">
          <a href="{{ route('productos.index') }}">Ver todos los productos <i class="fas fa-arrow-right ml-1"></i></a>
        </div>
      </div>
    </li>

    <!-- Acciones rápidas -->
    <li class="nav-item dropdown">
      <a class="nav-link icon-btn" data-toggle="dropdown" href="#" title="Acciones rápidas">
        <i class="fas fa-plus"></i>
      </a>
      <div class="dropdown-menu dropdown-menu-right kairos-dropdown" style="min-width: 260px;">
        <div class="dropdown-header-custom">
          <span>Acciones Rápidas</span>
        </div>
        <a href="{{ route('clientes.create') }}" class="quick-action-item">
          <div class="qa-icon" style="background: rgba(99,102,241,0.12); color: #6366f1;">
            <i class="fas fa-user-plus"></i>
          </div>
          <div class="qa-text">
            <span class="qa-title">Nuevo Cliente</span>
            <span class="qa-sub">Registrar cliente</span>
          </div>
        </a>
        <a href="{{ route('productos.create') }}" class="quick-action-item">
          <div class="qa-icon" style="background: rgba(207,166,59,0.12); color: #cfa63b;">
            <i class="fas fa-box"></i>
          </div>
          <div class="qa-text">
            <span class="qa-title">Nuevo Producto</span>
            <span class="qa-sub">Agregar al inventario</span>
          </div>
        </a>
        <a href="{{ route('facturas.create') }}" class="quick-action-item">
          <div class="qa-icon" style="background: rgba(139,92,246,0.12); color: #8b5cf6;">
            <i class="fas fa-file-invoice"></i>
          </div>
          <div class="qa-text">
            <span class="qa-title">Nueva Factura</span>
            <span class="qa-sub">Emitir factura</span>
          </div>
        </a>
        <a href="{{ route('compras.create') }}" class="quick-action-item">
          <div class="qa-icon" style="background: rgba(244,63,94,0.12); color: #f43f5e;">
            <i class="fas fa-shopping-cart"></i>
          </div>
          <div class="qa-text">
            <span class="qa-title">Nueva Compra</span>
            <span class="qa-sub">Registrar compra</span>
          </div>
        </a>
      </div>
    </li>

    <!-- Pantalla completa -->
    <li class="nav-item">
      <a class="nav-link icon-btn" data-widget="fullscreen" href="#" role="button" title="Pantalla completa">
        <i class="fas fa-expand-alt"></i>
      </a>
    </li>

    <!-- Divisor -->
    <li class="nav-item">
      <div class="nav-divider"></div>
    </li>

    @auth
    <!-- Usuario -->
    <li class="nav-item dropdown">
      <a class="nav-link user-pill" data-toggle="dropdown" href="#">
        <div class="user-avatar-pill">
          {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
        </div>
        <div class="user-pill-info d-none d-lg-flex">
          <span class="user-pill-name">{{ Str::limit(Auth::user()->name, 14) }}</span>
          <span class="user-pill-role">{{ \App\Models\User::ROLES[Auth::user()->rol] ?? 'Usuario' }}</span>
        </div>
        <i class="fas fa-chevron-down user-pill-chevron d-none d-lg-inline-block"></i>
      </a>

      <div class="dropdown-menu dropdown-menu-right kairos-dropdown user-kairos-dropdown">
        <div class="user-dd-header">
          <div class="user-dd-avatar">
            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
          </div>
          <div class="user-dd-info">
            <span class="user-dd-name">{{ Auth::user()->name }}</span>
            <span class="user-dd-email">{{ Auth::user()->email }}</span>
            <span class="user-dd-badge">{{ \App\Models\User::ROLES[Auth::user()->rol] ?? 'Usuario' }}</span>
          </div>
        </div>

        <div class="dd-section-label">Mi cuenta</div>

        <a href="#" class="dd-item" data-toggle="modal" data-target="#modalActividad">
          <i class="fas fa-history"></i>
          <span>Actividad reciente</span>
          <i class="fas fa-chevron-right dd-item-arrow"></i>
        </a>

        <a href="{{ route('perfil.password') }}" class="dd-item">
          <i class="fas fa-key"></i>
          <span>Cambiar contraseña</span>
          <i class="fas fa-chevron-right dd-item-arrow"></i>
        </a>

        <div class="dd-divider"></div>

        <a class="dd-item dd-logout" href="#"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
          <i class="fas fa-sign-out-alt"></i>
          <span>Cerrar Sesión</span>
        </a>
        <form id="logout-form" action="{{ url('/logout') }}" method="POST" style="display:none;">
          @csrf
        </form>
      </div>
    </li>
    @else
    <li class="nav-item">
      <a class="nav-link login-btn" href="{{ route('login') }}">
        <i class="fas fa-sign-in-alt mr-1"></i> Iniciar sesión
      </a>
    </li>
    @endauth

  </ul>
</nav>

<!-- ===== MODAL ACTIVIDAD RECIENTE ===== -->
@auth
@php
  $cliCount  = isset($clientes)    ? (is_numeric($clientes)    ? (int)$clientes    : $clientes->count())    : 0;
  $provCount = isset($proveedores) ? (is_numeric($proveedores) ? (int)$proveedores : $proveedores->count()) : 0;
  $prodCount = isset($productos)   ? (is_numeric($productos)   ? (int)$productos   : $productos->count())   : 0;
  $factCount = isset($facturas)    ? (is_numeric($facturas)    ? (int)$facturas    : $facturas->count())    : 0;
  $totalRegistros = $cliCount + $provCount + $prodCount;
@endphp

<div class="modal fade" id="modalActividad" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content actividad-modal">

      <!-- Header -->
      <div class="actividad-header">
        <div class="actividad-header-left">
          <div class="actividad-header-icon">
            <i class="fas fa-history"></i>
          </div>
          <div>
            <h5 class="actividad-title">Actividad Reciente</h5>
            <span class="actividad-sub">Últimas acciones de {{ Auth::user()->name }}</span>
          </div>
        </div>
        <button type="button" class="actividad-close" data-dismiss="modal">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Body -->
      <div class="actividad-body">

        <!-- Resumen rápido -->
        <div class="actividad-resumen">
          <div class="resumen-item">
            <span class="resumen-num" style="color:#6366f1;">{{ $cliCount }}</span>
            <span class="resumen-label">Clientes</span>
          </div>
          <div class="resumen-divider"></div>
          <div class="resumen-item">
            <span class="resumen-num" style="color:#10b981;">{{ $provCount }}</span>
            <span class="resumen-label">Proveedores</span>
          </div>
          <div class="resumen-divider"></div>
          <div class="resumen-item">
            <span class="resumen-num" style="color:#8b5cf6;">{{ $factCount }}</span>
            <span class="resumen-label">Facturas</span>
          </div>
          <div class="resumen-divider"></div>
          <div class="resumen-item">
            <span class="resumen-num" style="color:#cfa63b;">{{ $prodCount }}</span>
            <span class="resumen-label">Productos</span>
          </div>
        </div>

        <!-- Timeline -->
        <div class="actividad-section-label">
          <i class="fas fa-clock mr-1"></i> Sesión actual
        </div>

        <div class="actividad-timeline">
          <div class="timeline-item">
            <div class="timeline-dot" style="background: linear-gradient(135deg,#cfa63b,#e0bf6b);"></div>
            <div class="timeline-content">
              <span class="timeline-text">Sesión iniciada correctamente</span>
              <span class="timeline-time">{{ Auth::user()->updated_at->diffForHumans() }}</span>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-dot" style="background: linear-gradient(135deg,#667eea,#764ba2);"></div>
            <div class="timeline-content">
              <span class="timeline-text">Accedió al Dashboard principal</span>
              <span class="timeline-time">Hoy, {{ now()->format('h:i A') }}</span>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-dot" style="background: linear-gradient(135deg,#11998e,#38ef7d);"></div>
            <div class="timeline-content">
              <span class="timeline-text">Sistema con {{ $totalRegistros }} registros activos</span>
              <span class="timeline-time">En tiempo real</span>
            </div>
          </div>
          <div class="timeline-item">
            <div class="timeline-dot" style="background: linear-gradient(135deg,#4facfe,#00f2fe);"></div>
            <div class="timeline-content">
              <span class="timeline-text">Cuenta creada el {{ Auth::user()->created_at->format('d/m/Y') }}</span>
              <span class="timeline-time">{{ Auth::user()->created_at->diffForHumans() }}</span>
            </div>
          </div>
        </div>

        <!-- Info cuenta -->
        <div class="actividad-section-label mt-3">
          <i class="fas fa-user mr-1"></i> Información de cuenta
        </div>

        <div class="cuenta-info">
          <div class="cuenta-row">
            <span class="cuenta-label"><i class="fas fa-envelope"></i> Correo</span>
            <span class="cuenta-value">{{ Auth::user()->email }}</span>
          </div>
          <div class="cuenta-row">
            <span class="cuenta-label"><i class="fas fa-calendar-plus"></i> Miembro desde</span>
            <span class="cuenta-value">{{ Auth::user()->created_at->isoFormat('D [de] MMMM [de] YYYY') }}</span>
          </div>
          <div class="cuenta-row">
            <span class="cuenta-label"><i class="fas fa-shield-alt"></i> Rol</span>
            <span class="cuenta-value"><span class="rol-badge">{{ \App\Models\User::ROLES[Auth::user()->rol] ?? 'Usuario' }}</span></span>
          </div>
          <div class="cuenta-row">
            <span class="cuenta-label"><i class="fas fa-circle" style="color:#27ae60; font-size:0.6rem;"></i> Estado</span>
            <span class="cuenta-value" style="color:#27ae60; font-weight:600;">Activo</span>
          </div>
        </div>

      </div>

      <!-- Footer -->
      <div class="actividad-footer">
        <button type="button" class="btn-actividad-cerrar" data-dismiss="modal">Cerrar</button>
        <a class="btn-actividad-logout" href="#"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
          <i class="fas fa-sign-out-alt mr-1"></i> Cerrar Sesión
        </a>
      </div>

    </div>
  </div>
</div>
@endauth

<style>
/* ===== BASE ===== */
.navbar-custom {
  background: #1a1d23;
  border-bottom: 1px solid rgba(255,255,255,.07);
  box-shadow: 0 2px 12px rgba(0,0,0,.3);
  padding: 0 1rem;
  height: 60px;
  flex-wrap: nowrap;
  align-items: center;
  /* width: auto — NO poner width:100%, eso provoca overflow con margin-left */
}
.menu-toggle {
  color: rgba(255,255,255,.6) !important; font-size: 1.1rem;
  padding: 0.5rem 0.6rem; border-radius: 8px; transition: all 0.2s;
}
.menu-toggle:hover { background: rgba(255,255,255,.08); color: white !important; }

/* ===== BREADCRUMB ===== */
.breadcrumb-nav {
  display: flex; align-items: center; gap: 0.4rem;
  padding: 0.35rem 0.75rem;
  background: rgba(255,255,255,.07);
  border-radius: 8px; border: 1px solid rgba(255,255,255,.1);
}
.breadcrumb-home { color: #cfa63b; font-size: 0.8rem; }
.breadcrumb-sep { color: rgba(255,255,255,.2); font-size: 0.75rem; }
.breadcrumb-current { color: rgba(255,255,255,.7); font-size: 0.8rem; font-weight: 600; }

/* ===== BRAND CENTER ===== */
.navbar-brand-center {
  flex: 1;                       /* ocupa el espacio entre left y right */
  display: flex;
  align-items: center;
  justify-content: center;       /* centra el texto dentro del espacio disponible */
  gap: 0.6rem;
  pointer-events: none;          /* no intercepta clics del área central */
}
.brand-name { font-size: 1rem; font-weight: 800; color: white; letter-spacing: 2px; text-transform: uppercase; }
.brand-dot { width: 6px; height: 6px; background: linear-gradient(135deg, #cfa63b, #e0bf6b); border-radius: 50%; }

/* ===== ICON BUTTONS ===== */
.icon-btn {
  width: 38px; height: 38px;
  display: flex !important; align-items: center; justify-content: center;
  border-radius: 10px; color: rgba(255,255,255,.55) !important;
  font-size: 1rem; position: relative; transition: all 0.2s;
}
.icon-btn:hover { background: rgba(255,255,255,.09); color: white !important; }
.icon-badge {
  position: absolute; top: 4px; right: 4px;
  min-width: 16px; height: 16px;
  background: linear-gradient(135deg, #cfa63b, #e0bf6b);
  color: white; font-size: 0.6rem; font-weight: 700;
  border-radius: 8px; display: flex; align-items: center;
  justify-content: center; padding: 0 3px; border: 2px solid white;
}

/* ===== DIVISOR ===== */
.nav-divider { width: 1px; height: 28px; background: rgba(255,255,255,.12); margin: 0 0.5rem; }

/* ===== DROPDOWN BASE ===== */
.kairos-dropdown {
  border: none; border-radius: 14px;
  box-shadow: 0 8px 40px rgba(0,0,0,0.12), 0 2px 10px rgba(0,0,0,0.06);
  padding: 0; overflow: hidden; margin-top: 0.5rem;
  animation: ddFadeIn 0.2s ease;
}
@keyframes ddFadeIn {
  from { opacity: 0; transform: translateY(-6px); }
  to   { opacity: 1; transform: translateY(0); }
}
.dropdown-header-custom {
  display: flex; align-items: center; justify-content: space-between;
  padding: 0.9rem 1.1rem 0.7rem; font-weight: 700;
  font-size: 0.85rem; color: #111827; border-bottom: 1px solid #f3f4f6;
}
.badge-count {
  background: linear-gradient(135deg, #cfa63b, #e0bf6b);
  color: white; font-size: 0.65rem; padding: 0.2rem 0.6rem;
  border-radius: 20px; font-weight: 700;
}

/* ===== NOTIFICACIONES ===== */
.badge-danger-notif { background: linear-gradient(135deg,#e74c3c,#c0392b) !important; }
.notif-section-label { padding: .4rem 1.1rem; font-size: .7rem; font-weight: 700; color: #e74c3c; text-transform: uppercase; letter-spacing: .5px; background: rgba(231,76,60,.04); }
.notif-item-link { text-decoration: none; display: flex; }
.notif-item-link:hover { text-decoration: none; }
.notif-item {
  display: flex; align-items: center; gap: 0.75rem;
  padding: 0.75rem 1.1rem; transition: background 0.15s; cursor: pointer;
}
.notif-item:hover { background: #f9fafb; }
.notif-icon-wrap {
  width: 38px; height: 38px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.9rem; flex-shrink: 0;
}
.notif-body { display: flex; flex-direction: column; gap: 0.15rem; }
.notif-text { font-size: 0.82rem; color: #374151; font-weight: 500; }
.notif-time { font-size: 0.72rem; color: #9ca3af; }
.dropdown-footer-custom { padding: 0.75rem 1.1rem; border-top: 1px solid #f3f4f6; text-align: center; }
.dropdown-footer-custom a { font-size: 0.82rem; color: #cfa63b; font-weight: 600; text-decoration: none; }

/* ===== QUICK ACTIONS ===== */
.quick-action-item {
  display: flex; align-items: center; gap: 0.75rem;
  padding: 0.7rem 1.1rem; text-decoration: none; transition: background 0.15s;
}
.quick-action-item:hover { background: #f9fafb; text-decoration: none; }
.qa-icon {
  width: 36px; height: 36px; border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  font-size: 0.85rem; flex-shrink: 0;
}
.qa-text { display: flex; flex-direction: column; gap: 0.1rem; }
.qa-title { font-size: 0.84rem; font-weight: 600; color: #1f2937; }
.qa-sub { font-size: 0.72rem; color: #9ca3af; }

/* ===== USER PILL ===== */
.user-pill {
  display: flex !important; align-items: center; gap: 0.6rem;
  padding: 0.35rem 0.6rem !important; border-radius: 40px;
  border: 1px solid rgba(255,255,255,.12); background: rgba(255,255,255,.07);
  transition: all 0.2s; color: rgba(255,255,255,.8) !important;
}
.user-pill:hover { border-color: rgba(207,166,59,.5); background: rgba(207,166,59,.1); box-shadow: 0 2px 8px rgba(207,166,59,.15); }
.user-avatar-pill {
  width: 32px; height: 32px;
  background: linear-gradient(135deg, #cfa63b, #e0bf6b);
  border-radius: 50%; display: flex; align-items: center;
  justify-content: center; color: white; font-weight: 700;
  font-size: 0.85rem; flex-shrink: 0;
}
.user-pill-info { display: flex; flex-direction: column; gap: 0; line-height: 1.1; }
.user-pill-name { font-size: 0.82rem; font-weight: 600; color: rgba(255,255,255,.9); }
.user-pill-role { font-size: 0.68rem; color: rgba(255,255,255,.4); }
.user-pill-chevron { font-size: 0.65rem; color: rgba(255,255,255,.35); margin-left: 0.1rem; }

/* ===== USER DROPDOWN ===== */
.user-kairos-dropdown { min-width: 290px; }
.user-dd-header {
  display: flex; align-items: center; gap: 1rem; padding: 1.25rem;
  background: linear-gradient(135deg, #1f2937 0%, #374151 100%);
}
.user-dd-avatar {
  width: 50px; height: 50px;
  background: linear-gradient(135deg, #cfa63b, #e0bf6b);
  border-radius: 14px; display: flex; align-items: center;
  justify-content: center; color: white; font-weight: 700;
  font-size: 1.3rem; flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(207,166,59,0.4);
}
.user-dd-info { display: flex; flex-direction: column; gap: 0.15rem; overflow: hidden; }
.user-dd-name { font-weight: 700; color: white; font-size: 0.95rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-dd-email { font-size: 0.75rem; color: rgba(255,255,255,0.6); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.user-dd-badge {
  display: inline-block; margin-top: 0.2rem;
  background: rgba(207,166,59,0.25); color: #e0bf6b;
  font-size: 0.65rem; font-weight: 700; padding: 0.1rem 0.5rem;
  border-radius: 20px; text-transform: uppercase; letter-spacing: 0.5px; width: fit-content;
}
.dd-section-label {
  padding: 0.6rem 1.1rem 0.3rem; font-size: 0.68rem;
  font-weight: 700; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px;
}
.dd-item {
  display: flex; align-items: center; gap: 0.75rem;
  padding: 0.65rem 1.1rem; color: #374151; text-decoration: none;
  font-size: 0.84rem; font-weight: 500; transition: all 0.15s;
}
.dd-item:hover { background: #f9fafb; color: #111827; text-decoration: none; padding-left: 1.35rem; }
.dd-item i:first-child { width: 18px; text-align: center; color: #6b7280; font-size: 0.9rem; }
.dd-item:hover i:first-child { color: #cfa63b; }
.dd-item-arrow { margin-left: auto; font-size: 0.65rem !important; color: #d1d5db !important; width: auto !important; }
.dd-divider { height: 1px; background: #f3f4f6; margin: 0.25rem 0; }
.dd-logout { color: #ef4444 !important; font-weight: 600 !important; }
.dd-logout:hover { background: #fff5f5 !important; }
.dd-logout i:first-child { color: #ef4444 !important; }

/* ===== LOGIN BTN ===== */
.login-btn {
  padding: 0.45rem 1.1rem !important; border-radius: 20px;
  background: linear-gradient(135deg, #cfa63b, #e0bf6b);
  color: white !important; font-weight: 600; font-size: 0.85rem;
  transition: all 0.2s; box-shadow: 0 2px 8px rgba(207,166,59,0.3);
}
.login-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 14px rgba(207,166,59,0.4); }

/* ===== MODAL ACTIVIDAD ===== */
.actividad-modal { border: none; border-radius: 20px; overflow: hidden; box-shadow: 0 25px 60px rgba(0,0,0,0.2); }
.actividad-header {
  display: flex; align-items: center; justify-content: space-between;
  padding: 1.5rem 1.75rem;
  background: linear-gradient(135deg, #1f2937 0%, #374151 100%);
}
.actividad-header-left { display: flex; align-items: center; gap: 1rem; }
.actividad-header-icon {
  width: 44px; height: 44px;
  background: linear-gradient(135deg, #cfa63b, #e0bf6b);
  border-radius: 12px; display: flex; align-items: center;
  justify-content: center; color: white; font-size: 1.1rem;
  box-shadow: 0 4px 12px rgba(207,166,59,0.4);
}
.actividad-title { color: white; font-weight: 700; font-size: 1.05rem; margin: 0 0 0.1rem; }
.actividad-sub { color: rgba(255,255,255,0.55); font-size: 0.78rem; }
.actividad-close {
  width: 36px; height: 36px; background: rgba(255,255,255,0.1);
  border: none; border-radius: 10px; color: rgba(255,255,255,0.7);
  font-size: 0.9rem; cursor: pointer; transition: all 0.2s;
  display: flex; align-items: center; justify-content: center;
}
.actividad-close:hover { background: rgba(255,255,255,0.2); color: white; }
.actividad-body { padding: 1.5rem 1.75rem; background: #f9fafb; }
.actividad-resumen {
  display: flex; align-items: center; justify-content: space-around;
  background: white; border-radius: 14px; padding: 1.25rem;
  margin-bottom: 1.5rem; box-shadow: 0 1px 8px rgba(0,0,0,0.06);
}
.resumen-item { display: flex; flex-direction: column; align-items: center; gap: 0.25rem; }
.resumen-num { font-size: 1.8rem; font-weight: 800; line-height: 1; }
.resumen-label { font-size: 0.72rem; color: #9ca3af; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
.resumen-divider { width: 1px; height: 40px; background: #e5e7eb; }
.actividad-section-label { font-size: 0.72rem; font-weight: 700; color: #9ca3af; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.75rem; }
.actividad-timeline {
  display: flex; flex-direction: column; background: white;
  border-radius: 14px; padding: 0.5rem 1.25rem;
  box-shadow: 0 1px 8px rgba(0,0,0,0.06); margin-bottom: 1rem;
}
.timeline-item { display: flex; align-items: center; gap: 1rem; padding: 0.85rem 0; border-bottom: 1px solid #f3f4f6; }
.timeline-item:last-child { border-bottom: none; }
.timeline-dot { width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0; box-shadow: 0 2px 6px rgba(0,0,0,0.15); }
.timeline-content { display: flex; flex-direction: column; gap: 0.15rem; flex: 1; }
.timeline-text { font-size: 0.84rem; color: #374151; font-weight: 500; }
.timeline-time { font-size: 0.72rem; color: #9ca3af; }
.cuenta-info { background: white; border-radius: 14px; padding: 0.5rem 1.25rem; box-shadow: 0 1px 8px rgba(0,0,0,0.06); }
.cuenta-row { display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid #f3f4f6; }
.cuenta-row:last-child { border-bottom: none; }
.cuenta-label { font-size: 0.8rem; color: #9ca3af; font-weight: 500; display: flex; align-items: center; gap: 0.5rem; }
.cuenta-label i { width: 14px; text-align: center; color: #cfa63b; }
.cuenta-value { font-size: 0.84rem; color: #1f2937; font-weight: 600; }
.rol-badge {
  background: linear-gradient(135deg, rgba(207,166,59,0.15), rgba(224,191,107,0.15));
  color: #b8942f; font-size: 0.72rem; font-weight: 700;
  padding: 0.2rem 0.7rem; border-radius: 20px;
  border: 1px solid rgba(207,166,59,0.3);
}
.actividad-footer {
  display: flex; align-items: center; justify-content: flex-end;
  gap: 0.75rem; padding: 1rem 1.75rem;
  background: white; border-top: 1px solid #f3f4f6;
}
.btn-actividad-cerrar {
  padding: 0.5rem 1.25rem; border-radius: 10px;
  border: 1px solid #e5e7eb; background: #f9fafb;
  color: #6b7280; font-size: 0.84rem; font-weight: 600;
  cursor: pointer; transition: all 0.2s;
}
.btn-actividad-cerrar:hover { background: #e5e7eb; color: #374151; }
.btn-actividad-logout {
  padding: 0.5rem 1.25rem; border-radius: 10px;
  background: linear-gradient(135deg, #ef4444, #dc2626);
  color: white; font-size: 0.84rem; font-weight: 600;
  text-decoration: none; transition: all 0.2s;
  box-shadow: 0 2px 8px rgba(239,68,68,0.3);
}
.btn-actividad-logout:hover { color: white; text-decoration: none; box-shadow: 0 4px 14px rgba(239,68,68,0.4); transform: translateY(-1px); }

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
  .navbar-brand-center { display: none !important; }
  .nav-divider { display: none; }
}
@media (max-width: 576px) { .navbar-custom { padding: 0 0.75rem; } }
</style>
