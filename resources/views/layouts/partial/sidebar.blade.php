<!-- Main Sidebar Container -->
<aside class="main-sidebar elevation-4" style="background-color: #ffffff; color: black;"> {{-- Fondo blanco --}}
  <!-- Brand Logo -->
  <a href="#" class="brand-link text-center" style="background-color: #ffffff; color: black;">
    <img src="{{ asset('img/kairosimg.jpeg') }}" alt="kairos" class="brand-image img-circle elevation-3"
      style="opacity: .9; border: 2px solid #000;">
    <span class="brand-text font-weight-bold">Kairos</span>
  </a>

  <!-- Sidebar -->
  <div class="sidebar">
    <!-- SidebarSearch Form -->
    <div class="form-inline mt-3">
      <div class="input-group" data-widget="sidebar-search">
        <input class="form-control form-control-sidebar" type="search" placeholder="Buscar" aria-label="Buscar"
          style="background-color: #f0f0f0; color: black; border: none; font-weight: bold;">
        <div class="input-group-append">
          <button class="btn btn-sidebar" style="background-color: #e0e0e0; color: black;">
            <i class="fas fa-search fa-fw"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Sidebar Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">

        <li class="nav-item">
          <a href="{{route('productos.index')}}" class="nav-link text-dark">
            <i class="nav-icon fas fa-box text-dark"></i>
            <p>Producto</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{route('clientes.index')}}" class="nav-link text-dark">
            <i class="nav-icon fas fa-user-tie text-dark"></i>
            <p>Clientes</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('proveedores.index') }}" class="nav-link text-dark">
            <i class="nav-icon fas fa-truck text-dark"></i>
            <p>Proveedores</p>
          </a>
        <li class="nav-item">
          <a href="{{ route('vendedores.index') }}" class="nav-link text-dark">
            <i class="nav-icon fas fa-user-tie text-dark"></i>
            <p>Vendedores</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('facturas.index') }}" class="nav-link text-dark">
            <i class="nav-icon fas fa-file-invoice text-dark"></i>
            <p>Facturas</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('compras.index') }}" class="nav-link text-dark">
            <i class="nav-icon fas fa-shopping-cart text-dark"></i>
            <p>Compras</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('carteraProveedores.index') }}" class="nav-link text-dark">
            <i class="nav-icon fas fa-wallet text-dark"></i>
            <p>Cartera de Proveedores</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('carteraClientes.index') }}" class="nav-link text-dark">
            <i class="nav-icon fas fa-wallet text-dark"></i>
            <p>Cartera de Clientes</p>
          </a>
        </li>
        <li class="nav-item">
          <a href="{{ route('pagos.index') }}" class="nav-link text-dark">
            <i class="nav-icon fas fa-money-bill text-dark"></i>
            <p>Pagos</p>
          </a>
        </li>

        <li class="nav-item">
          <a href="#" class="nav-link text-dark">
            <i class="nav-icon fas fa-copy text-dark"></i>
            <p>
              Layout Options
              <i class="fas fa-angle-left right"></i>
            </p>
          </a>
          <ul class="nav nav-treeview">
            <li class="nav-item">
              <a href="pages/layout/top-nav.html" class="nav-link text-dark">
                <i class="far fa-circle nav-icon text-dark"></i>
                <p>Top Navigation</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="pages/layout/top-nav-sidebar.html" class="nav-link text-dark">
                <i class="far fa-circle nav-icon text-dark"></i>
                <p>Top Navigation + Sidebar</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="pages/layout/boxed.html" class="nav-link text-dark">
                <i class="far fa-circle nav-icon text-dark"></i>
                <p>Boxed</p>
              </a>
            </li>
            <li class="nav-item">
              <a href="pages/layout/fixed-sidebar.html" class="nav-link text-dark">
                <i class="far fa-circle nav-icon text-dark"></i>
                <p>Fixed Sidebar</p>
              </a>
            </li>
          </ul>
        </li>

      </ul>
    </nav>
    <!-- /.sidebar-menu -->
  </div>
  <!-- /.sidebar -->
</aside>