{{-- crear:crud añade aquí un enlace por cada módulo --}}
<li class="nav-item"><a class="nav-link {{ request()->routeIs('categorias.*') ? 'active' : '' }}" href="{{ route('categorias.index') }}">Categorías</a></li>
<li class="nav-item"><a class="nav-link {{ request()->routeIs('productos.*') ? 'active' : '' }}" href="{{ route('productos.index') }}">Productos</a></li>
{{-- crud:menu --}}
