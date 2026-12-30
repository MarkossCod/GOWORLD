@extends('layouts.app')
@section('title', 'Quadro')
@push('css')<link rel="stylesheet" href="{{ asset('css/board.css') }}"><link rel="stylesheet" href="{{ asset('css/world.css') }}">@endpush
@use('App\Models\Item')

@section('content')
@if (! $trip)
  <div class="card empty">
    <img src="{{ asset('img/logo-globe.png') }}" alt="">
    <h2>Crie uma viagem primeiro</h2>
    <p>O quadro guarda os lugares, passeios e hotéis de uma viagem. Comece escolhendo o destino.</p>
    <button class="btn" type="button" data-trip-new>Nova viagem</button>
  </div>
@else
  @php $byTier = $trip->items->groupBy('tier'); @endphp
  <section class="board-wrap" id="board" data-reorder="{{ route('items.reorder', $trip) }}" data-can-edit="{{ $canEdit ? 1 : 0 }}">
    <header class="board-head">
      <div>
        <h1>Quadro · {{ $trip->title() }}</h1>
        <p>Tudo o que a viagem pode ter, por prioridade.
          @if ($canEdit)<span class="hint">Arraste um card, ou selecione e use as setas do teclado para mover.</span>@else<span class="tag">Somente leitura</span>@endif
        </p>
      </div>
      <div class="head-acts">
        @if ($canEdit)<button class="btn world-btn" type="button" data-world><span class="orb xs" data-orb></span>Sugerir com o World</button>@endif
        <span class="count-pill" id="countAll">{{ $trip->items->count() }} {{ $trip->items->count() === 1 ? 'card' : 'cards' }}</span>
      </div>
    </header>

    <div class="board-tools">
      <label class="search"><svg class="i"><use href="#i-buscar"/></svg><span class="sr">Buscar cards</span><input type="search" id="q" placeholder="Buscar por nome, cidade ou nota"></label>
      <label class="kind-filter"><span class="sr">Filtrar por tipo</span>
        <select id="kindFilter">
          <option value="">Todos os tipos</option>
          @foreach (Item::KINDS as $k => [$label])<option value="{{ $k }}">{{ $label }}</option>@endforeach
        </select>
      </label>
      <span class="sp"></span>
      <button class="btn ghost hide-sm" type="button" id="equalW" title="Deixar todas as colunas com a mesma largura"><svg class="i"><use href="#i-quadro"/></svg>Larguras iguais</button>
      @if ($canEdit)
        <button class="btn" type="button" data-item-new=""><svg class="i"><use href="#i-plus"/></svg>Novo card</button>
      @endif
    </div>

    {{-- celular: uma coluna por vez --}}
    <nav class="col-tabs" aria-label="Colunas">
      @foreach (Item::TIERS as $t => [$label, $color])
        <button type="button" data-tab="{{ $t }}" @if($loop->first) aria-pressed="true" @endif><i style="background:{{ $color }}"></i>{{ $label }} <b data-count="{{ $t }}">{{ $byTier->get($t, collect())->count() }}</b></button>
      @endforeach
    </nav>

    <div class="kanban" id="kanban">
      @foreach (Item::TIERS as $t => [$label, $color, $sub])
        @php $items = $byTier->get($t, collect()); @endphp
        <section class="kcol @if($loop->first) on @endif" data-tier="{{ $t }}" aria-label="{{ $label }}">
          <header>
            <i style="background:{{ $color }}"></i><h3>{{ $label }}</h3>
            <b class="n" data-count="{{ $t }}">{{ $items->count() }}</b>
            <span class="sum" data-sum="{{ $t }}">R$ {{ number_format($items->sum(fn ($i) => $i->costBrl($trip->rate)), 0, ',', '.') }}</span>
          </header>
          <p class="kcol-sub">{{ $sub }}</p>
          <div class="klist" data-list="{{ $t }}">
            @foreach ($items as $it)@include('partials.item-card')@endforeach
          </div>
          <p class="kempty">Nenhum card aqui.</p>
          @if ($canEdit)<button class="kadd" type="button" data-item-new="{{ $t }}"><svg class="i"><use href="#i-plus"/></svg>Adicionar card</button>@endif
          <span class="resize" role="separator" aria-orientation="vertical" tabindex="0" aria-label="Largura da coluna {{ $label }}" title="Arraste para mudar a largura · duplo clique iguala"></span>
        </section>
      @endforeach
    </div>
  </section>

  @if ($canEdit)@include('partials.item-dialog')@include('partials.world-chat')@endif
@endif
@endsection

@push('js')<script src="{{ asset('js/item-dialog.js') }}"></script><script src="{{ asset('js/board.js') }}"></script>
@if ($trip && $canEdit)<script src="{{ asset('js/world-orb.js') }}"></script><script src="{{ asset('js/world.js') }}"></script>@endif
@endpush
