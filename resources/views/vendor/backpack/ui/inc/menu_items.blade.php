{{-- This file is used for menu items by any Backpack v6 theme --}}
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('dashboard') }}"><i class="las la-home"></i> Panel</a></li>

@if (backpack_user()?->isAdmin())
<x-backpack::menu-separator title="Administración de usuarios" />
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('user') }}"><i class="la la-user"></i> Usuarios</a></li>
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('user-delete-request') }}"><i class="la la-user-slash"></i> Peticiones de eliminación</a></li>
@endif

<x-backpack::menu-separator title="Administración de noticias" />
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('article') }}"><i class="la la-newspaper"></i> {{ backpack_user()?->isAdmin() ? 'Noticias' : 'Mis noticias' }}</a></li>
@if (backpack_user()?->isAdmin())
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('tag') }}"><i class="la la-tags"></i> Categorías</a></li>
@endif

<x-backpack::menu-separator title="Moderación" />
<li class="nav-item"><a class="nav-link" href="{{ backpack_url('comment') }}"><i class="la la-comments"></i> Comentarios</a></li>
