<!-- Main Sidebar Container -->
<aside class="main-sidebar kairos-sidebar">

  <!-- Brand -->
  <div class="kairos-brand">
    <a href="{{ route('home') }}" class="kairos-brand-link">
      <img src="{{ asset('img/logo-kairos-web.jpg') }}" alt="Kairos" class="kairos-brand-img">
      <div class="kairos-brand-text">
        <span class="kairos-brand-name">Kairos</span>
        <span class="kairos-brand-sub">Sistema de Inventario</span>
      </div>
    </a>
  </div>

  <!-- User Info -->
  @auth
  <div class="kairos-user">
    <div class="kairos-user-avatar">
      {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
    </div>
    <div class="kairos-user-info">
      <span class="kairos-user-name">{{ Str::limit(Auth::user()->name, 18) }}</span>
      <span class="kairos-user-role">{{ \App\Models\User::ROLES[Auth::user()->rol] ?? 'Usuario' }}</span>
    </div>
    <div class="kairos-user-status"></div>
  </div>
  @endauth

  <!-- Search -->
  <div class="kairos-search-wrap">
    <div class="kairos-search">
      <i class="fas fa-search kairos-search-icon"></i>
      <input type="text" id="sidebar-search" placeholder="Buscar módulo..." class="kairos-search-input">
    </div>
  </div>

  <!-- Navigation -->
  <nav class="kairos-nav">
    <ul class="kairos-nav-list">

      <!-- Dashboard -->
      <li class="kairos-nav-item menu-item">
        <a href="{{ route('home') }}"
           class="kairos-nav-link {{ request()->routeIs('home') ? 'active' : '' }}"
           data-search="dashboard inicio">
          <span class="kairos-nav-icon"><i class="fas fa-tachometer-alt"></i></span>
          <span class="kairos-nav-label">Dashboard</span>
          @if(request()->routeIs('home'))
            <span class="kairos-nav-dot"></span>
          @endif
        </a>
      </li>

      {{-- Secciones y módulos: App\Support\Menu. Las secciones vacías no se muestran. --}}
      @foreach(\App\Support\Menu::para(auth()->user()) as $seccion => $modulos)
      <li class="kairos-nav-section">
        <span>{{ $seccion }}</span>
      </li>
      @foreach($modulos as $m)
      @php $activo = request()->routeIs($m['activo']); $badge = isset($m['badge']) ? ($m['badge'])() : 0; @endphp
      <li class="kairos-nav-item menu-item">
        <a href="{{ route($m['ruta']) }}"
           class="kairos-nav-link {{ $activo ? 'active' : '' }}"
           data-search="{{ $m['buscar'] }} {{ mb_strtolower($seccion) }}">
          <span class="kairos-nav-icon"><i class="fas {{ $m['icono'] }}"></i></span>
          <span class="kairos-nav-label">{{ $m['etiqueta'] }}</span>
          @if($badge > 0)
            <span class="kairos-nav-badge kairos-badge-danger">{{ $badge }}</span>
          @endif
        </a>
      </li>
      @endforeach
      @endforeach
    </ul>
  </nav>

  <!-- Footer -->
  @auth
  <div class="kairos-sidebar-footer">
    <a href="#" class="kairos-logout"
       onclick="event.preventDefault(); document.getElementById('sidebar-logout-form').submit();">
      <i class="fas fa-sign-out-alt"></i>
      <span>Cerrar Sesión</span>
    </a>
    <form id="sidebar-logout-form" action="{{ url('/logout') }}" method="POST" style="display:none;">
      @csrf
    </form>
  </div>
  @endauth

</aside>

<style>
/* ── SIDEBAR BASE ── */
.kairos-sidebar {
  width: 250px !important;
  background: #0f1117 !important;
  display: flex;
  flex-direction: column;
  border-right: 1px solid rgba(255,255,255,.06);
  z-index: 1038;   /* por encima del overlay mobile (1030) */
}

/* ── BRAND ── */
.kairos-brand {
  padding: 1.1rem 1.1rem .9rem;
  border-bottom: 1px solid rgba(255,255,255,.06);
  flex-shrink: 0;
}
.kairos-brand-link {
  display: flex; align-items: center; gap: .8rem; text-decoration: none;
}
.kairos-brand-link:hover { text-decoration: none; }
.kairos-brand-img {
  width: 40px; height: 40px; border-radius: 10px;
  object-fit: cover; border: 2px solid rgba(207,166,59,.5);
  box-shadow: 0 4px 12px rgba(207,166,59,.3); flex-shrink: 0;
}
.kairos-brand-name {
  display: block; font-size: 1.05rem; font-weight: 800;
  color: white; letter-spacing: .5px; line-height: 1.1;
}
.kairos-brand-sub {
  display: block; font-size: .63rem; color: rgba(255,255,255,.35);
  font-weight: 500; letter-spacing: .3px;
}

/* ── USER PANEL ── */
.kairos-user {
  margin: .75rem 1rem;
  padding: .75rem 1rem;
  background: rgba(255,255,255,.05);
  border-radius: 12px;
  display: flex; align-items: center; gap: .75rem;
  position: relative;
  flex-shrink: 0;
}
.kairos-user-avatar {
  width: 36px; height: 36px;
  background: linear-gradient(135deg, #cfa63b, #e0bf6b);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  color: white; font-weight: 700; font-size: .9rem;
  flex-shrink: 0;
}
.kairos-user-info { flex: 1; overflow: hidden; }
.kairos-user-name {
  display: block; font-size: .8rem; font-weight: 600;
  color: white; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.kairos-user-role {
  display: block; font-size: .68rem; color: rgba(255,255,255,.4); font-weight: 500;
}
.kairos-user-status {
  width: 8px; height: 8px; background: #10b981;
  border-radius: 50%; border: 2px solid #0f1117;
  position: absolute; top: 10px; right: 10px;
}

/* ── SEARCH ── */
.kairos-search-wrap { padding: .5rem 1rem .75rem; flex-shrink: 0; }
.kairos-search {
  display: flex; align-items: center;
  background: rgba(255,255,255,.07);
  border: 1px solid rgba(255,255,255,.1);
  border-radius: 10px;
  padding: .5rem .75rem;
  gap: .5rem;
  transition: border-color .2s;
}
.kairos-search:focus-within { border-color: rgba(207,166,59,.5); }
.kairos-search-icon { color: rgba(255,255,255,.3); font-size: .8rem; flex-shrink: 0; }
.kairos-search-input {
  background: none; border: none; outline: none;
  color: white; font-size: .8rem; width: 100%;
  font-family: 'Inter', sans-serif;
}
.kairos-search-input::placeholder { color: rgba(255,255,255,.3); }

/* ── NAV ── */
.kairos-nav { flex: 1; overflow-y: auto; padding: 0 .75rem; }
.kairos-nav::-webkit-scrollbar { width: 3px; }
.kairos-nav::-webkit-scrollbar-thumb { background: rgba(207,166,59,.3); border-radius: 3px; }
.kairos-nav-list { list-style: none; margin: 0; padding: 0; }

.kairos-nav-section {
  padding: 1rem .5rem .4rem;
  list-style: none;
}
.kairos-nav-section span {
  font-size: .65rem; font-weight: 700;
  color: rgba(255,255,255,.25);
  text-transform: uppercase; letter-spacing: 1.2px;
}

.kairos-nav-item { margin-bottom: 2px; }
.kairos-nav-link {
  display: flex; align-items: center; gap: .75rem;
  padding: .6rem .75rem;
  border-radius: 10px;
  text-decoration: none;
  color: rgba(255,255,255,.55);
  font-size: .84rem; font-weight: 500;
  transition: all .2s;
  position: relative;
}
.kairos-nav-link:hover {
  background: rgba(255,255,255,.07);
  color: rgba(255,255,255,.9);
  text-decoration: none;
}
.kairos-nav-link.active {
  background: linear-gradient(135deg, rgba(207,166,59,.2), rgba(224,191,107,.1));
  color: #e0bf6b;
  border: 1px solid rgba(207,166,59,.25);
}
.kairos-nav-link.active .kairos-nav-icon i { color: #e0bf6b; }

.kairos-nav-icon {
  width: 28px; height: 28px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.kairos-nav-icon i { font-size: .85rem; color: rgba(255,255,255,.4); transition: color .2s; }
.kairos-nav-link:hover .kairos-nav-icon i { color: rgba(255,255,255,.8); }

.kairos-nav-label { flex: 1; }

.kairos-nav-dot {
  width: 6px; height: 6px;
  background: #cfa63b; border-radius: 50%;
}
.kairos-nav-badge {
  font-size: .62rem; font-weight: 700;
  padding: .15rem .45rem; border-radius: 20px;
  line-height: 1.4;
}
.kairos-badge-danger { background: rgba(239,68,68,.2); color: #f87171; border: 1px solid rgba(239,68,68,.3); }

/* ── FOOTER ── */
.kairos-sidebar-footer {
  padding: .75rem 1rem 1rem;
  border-top: 1px solid rgba(255,255,255,.06);
  flex-shrink: 0;
}
.kairos-logout {
  display: flex; align-items: center; gap: .75rem;
  padding: .6rem .75rem; border-radius: 10px;
  color: rgba(255,255,255,.4); font-size: .82rem; font-weight: 500;
  text-decoration: none; transition: all .2s;
}
.kairos-logout:hover { background: rgba(239,68,68,.1); color: #f87171; text-decoration: none; }
.kairos-logout i { font-size: .85rem; }

/* ── HIDDEN ── */
.kairos-nav-item.hidden { display: none !important; }

/* collapse → el global app.blade usa left:-250px !important en .main-sidebar */
@media (max-width: 991.98px) {
  .kairos-sidebar { transition: left .28s ease-in-out; }
}
</style>

<script>
// Pure JS — no depende de jQuery (jQuery carga después en app.blade.php)
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('sidebar-search');
    if (!searchInput) return;

    searchInput.addEventListener('input', function () {
        var term = this.value.toLowerCase().trim();
        document.querySelectorAll('.kairos-nav-list .menu-item').forEach(function (item) {
            var link = item.querySelector('.kairos-nav-link');
            if (!link) return;
            var haystack = (link.textContent + ' ' + (link.getAttribute('data-search') || '')).toLowerCase();
            item.style.display = (term && !haystack.includes(term)) ? 'none' : '';
        });

        // Oculta el título de una sección cuando ninguno de sus módulos coincide.
        document.querySelectorAll('.kairos-nav-list .kairos-nav-section').forEach(function (seccion) {
            var visible = false, el = seccion.nextElementSibling;
            while (el && !el.classList.contains('kairos-nav-section')) {
                if (el.classList.contains('menu-item') && el.style.display !== 'none') visible = true;
                el = el.nextElementSibling;
            }
            seccion.style.display = visible ? '' : 'none';
        });
    });

    // Limpiar con Escape
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            this.value = '';
            this.dispatchEvent(new Event('input'));
        }
    });
});
</script>
