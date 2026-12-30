@php
  $pages = ['home' => ['Início', 'inicio'], 'quadro' => ['Quadro', 'quadro'], 'roteiro' => ['Roteiro', 'roteiro'],
            'cofrinho' => ['Cofrinho', 'cofrinho'], 'tarefas' => ['Tarefas', 'tarefas'], 'buscar' => ['Buscar', 'buscar']];
  $fmt = fn ($d) => $d?->locale('pt_BR')->translatedFormat('d M');
  $tripLine = fn ($t) => $t->countryName().($t->start_date ? ' · '.$fmt($t->start_date).($t->end_date ? ' a '.$fmt($t->end_date) : '') : ' · sem data');
@endphp
<!DOCTYPE html>
<html lang="pt-BR" @class(['gw-wait' => session('intro')])>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="referrer" content="no-referrer">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#1644b0">
<title>@yield('title', 'Início') · GoWorld</title>
<link rel="icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
@stack('css')
</head>
<body @class(['is-home' => request()->routeIs('home')])>
@include('partials.icons')
<header class="hdr">
  <a class="brand" href="{{ route('home') }}" aria-label="GoWorld, início"><img src="{{ asset('img/logo-globe.png') }}" alt=""><span>GoWorld</span></a>

  {{-- Seletor de viagem --}}
  <details class="switch" id="switch">
    <summary>
      @if ($currentTrip)
        <span class="cc">{{ $currentTrip->country }}</span>
        <span class="tt"><b>{{ $currentTrip->title() }}</b><small>{{ $tripLine($currentTrip) }}</small></span>
      @else
        <span class="cc"><svg class="i"><use href="#i-plane"/></svg></span>
        <span class="tt"><b>Nenhuma viagem</b><small>Crie a primeira</small></span>
      @endif
      <svg class="i" style="color:var(--soft)"><use href="#i-chev"/></svg>
    </summary>
    <div class="menu">
      @foreach ($allTrips as $t)
        <form method="POST" action="{{ route('trips.open', $t) }}">@csrf
          <button class="row @if($currentTrip?->id === $t->id) on @endif">
            <span class="cc">{{ $t->country }}</span>
            <span class="tt" style="flex:1"><b>{{ $t->title() }}</b><small>{{ $tripLine($t) }}</small></span>
            @if ($t->pivot->role !== 'owner')<span class="tag">Compartilhada</span>@endif
          </button>
        </form>
      @endforeach
      @if ($allTrips->isNotEmpty())<hr>@endif
      @if ($currentTrip && auth()->user()->can('update', $currentTrip))
        <button class="row" type="button" data-trip-edit='{{ json_encode($currentTrip->only(['id','country','name','people','reserve','rate','goal']) + ['start_date' => $currentTrip->start_date?->toDateString(), 'end_date' => $currentTrip->end_date?->toDateString(), 'owner' => auth()->user()->can('delete', $currentTrip)]) }}'>
          <span class="cc" style="background:var(--panel2);color:var(--blue)"><svg class="i"><use href="#i-edit"/></svg></span><b>Editar viagem atual</b>
        </button>
      @endif
      @if ($currentTrip && auth()->user()->can('delete', $currentTrip))
        <button class="row" type="button" data-share><span class="cc" style="background:var(--panel2);color:var(--blue)"><svg class="i"><use href="#i-users"/></svg></span><b>Compartilhar viagem</b></button>
      @elseif ($currentTrip)
        <form method="POST" action="{{ route('trips.destroy', $currentTrip) }}" onsubmit="return confirm('Sair desta viagem? Ela continua para os outros participantes.')">@csrf @method('DELETE')
          <button class="row"><span class="cc" style="background:#fdecec;color:var(--bad)"><svg class="i"><use href="#i-logout"/></svg></span><b>Sair desta viagem</b></button>
        </form>
      @endif
      <button class="row" type="button" data-trip-new><span class="cc" style="background:var(--sun);color:var(--ink)"><svg class="i"><use href="#i-plus"/></svg></span><b>Nova viagem</b></button>
      <button class="row" type="button" data-join><span class="cc" style="background:var(--panel2);color:var(--ink)"><svg class="i"><use href="#i-out"/></svg></span><b>Entrar com convite</b></button>
    </div>
  </details>

  <span class="sp"></span>

  {{-- Páginas (no celular viram a barra de baixo) --}}
  <nav aria-label="Páginas">
    <ul class="links">
      @foreach ($pages as $route => [$label, $icon])
        <li><a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif title="{{ $label }}"><svg class="i"><use href="#i-{{ $icon }}"/></svg><span>{{ $label }}</span></a></li>
      @endforeach
    </ul>
  </nav>

  {{-- Perfil do usuário --}}
  @php $me = auth()->user(); @endphp
  <details class="user" id="userMenu">
    <summary aria-label="Menu da conta"><span class="av">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span><svg class="i"><use href="#i-chev"/></svg></summary>
    <div class="menu">
      <div class="me">
        <span class="av lg">{{ mb_strtoupper(mb_substr($me->name, 0, 1)) }}</span>
        <div><b>{{ $me->name }}</b> @if($me->is_admin)<span class="tag">Admin</span>@endif<br><small>{{ '@'.$me->username }}</small></div>
      </div>
      <hr>
      <button class="row" type="button" data-trip-new><span class="cc" style="background:var(--sun);color:var(--ink)"><svg class="i"><use href="#i-plus"/></svg></span><b>Nova viagem</b></button>
      <form method="POST" action="{{ route('logout') }}">@csrf
        <button class="row"><span class="cc" style="background:#fdecec;color:var(--bad)"><svg class="i"><use href="#i-logout"/></svg></span><b>Sair da conta</b></button>
      </form>
    </div>
  </details>
</header>

@if ($currentTrip && auth()->user()->roleIn($currentTrip) === 'viewer')
  <p class="ro-bar" role="status"><svg class="i"><use href="#i-eye"/></svg>Você só pode ver esta viagem. Para editar, peça ao dono um convite de edição.</p>
@endif
<main>@yield('content')</main>

<nav class="tabbar" aria-label="Páginas">
  @foreach ($pages as $route => [$label, $icon])
    <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif><svg class="i"><use href="#i-{{ $icon }}"/></svg>{{ $label }}</a>
  @endforeach
</nav>

@include('partials.trip-dialog')
@include('partials.share-dialog')

@if (session('ok'))<div class="toast" role="status">{{ session('ok') }}</div>@endif

<script src="{{ asset('js/ui.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
@if (session('intro'))
  <script src="{{ asset('js/go-world-intro.js') }}"></script>
  <script>
    // A página aparece enquanto a logo se despede (transição cruzada)
    addEventListener('gwintro:exit', () => document.documentElement.classList.remove('gw-wait'), { once: true });
    GoWorldIntro.play().then(() => document.documentElement.classList.remove('gw-wait'));
  </script>
@endif
@stack('js')
</body>
</html>
