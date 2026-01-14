<!-- Navbar -->
<nav class="main-header navbar navbar-expand" style="background-color: #ffffff; color: black; border-bottom: 1px solid #ddd;">
  <!-- Left navbar links -->
  <ul class="navbar-nav">
    <li class="nav-item">
      <a class="nav-link" data-widget="pushmenu" href="#" role="button" style="color: black;">
        <i class="fas fa-bars"></i>
      </a>
    </li>
  </ul>

  <!-- Right navbar links -->
  <ul class="navbar-nav ml-auto align-items-center">
    @auth
      <li class="nav-item">
        <span class="nav-link text-dark">
          {{ Auth::user()->name }}
        </span>
      </li>
      <li class="nav-item" style="padding-left: 10px;">
        <a class="nav-link text-dark" href="{{ route('logout') }}"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
           title="Cerrar sesión">
          <i class="fas fa-sign-out-alt" style="font-size: 20px;"></i>
        </a>

        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
          @csrf
        </form>
      </li>
    @else
      <li class="nav-item">
        <a class="nav-link text-dark" href="{{ route('login') }}">Iniciar sesión</a>
      </li>
    @endauth
  </ul>
</nav>
<!-- /.navbar -->
