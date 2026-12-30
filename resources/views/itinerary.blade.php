@extends('layouts.app')
@section('title', 'Roteiro')
@push('css')<link rel="stylesheet" href="{{ asset('css/itinerary.css') }}">@endpush
@use('App\Models\Item')

@section('content')
@if (! $trip)
  <div class="card empty">
    <img src="{{ asset('img/logo-globe.png') }}" alt="">
    <h2>Crie uma viagem primeiro</h2>
    <p>O roteiro distribui os cards da viagem pelos dias e horários.</p>
    <button class="btn" type="button" data-trip-new>Nova viagem</button>
  </div>
@else
  <section class="cal-wrap" id="cal">
    <header class="cal-head">
      <div>
        <h1>Roteiro · {{ $trip->title() }}</h1>
        <p>
          @if ($trip->start_date)
            {{ $trip->start_date->locale('pt_BR')->translatedFormat('d \d\e M') }} a {{ $trip->days()[count($trip->days())]->locale('pt_BR')->translatedFormat('d \d\e M') }} · {{ count($trip->days()) }} dias.
          @else
            Sem data de ida: os dias aparecem só como Dia 1, Dia 2…
          @endif
          @if ($canEdit)<span class="hint">Arraste os cards para um dia ou horário.</span>@else<span class="tag">Somente leitura</span>@endif
        </p>
      </div>
      <div class="head-acts">
        <button class="btn ghost" type="button" id="pdfOpen"><svg class="i"><use href="#i-download"/></svg>Exportar PDF</button>
        @if ($canEdit)<button class="btn" type="button" data-item-new=""><svg class="i"><use href="#i-plus"/></svg>Novo evento</button>@endif
      </div>
    </header>

    {{-- barra 1: navegação no tempo (esquerda) e visão (direita) --}}
    <div class="cal-bar">
      <div class="navs" id="navs">
        <button class="btn ghost" type="button" data-go="today">Hoje</button>
        <div class="arrows">
          <button type="button" data-nav="-1" aria-label="Anterior"><svg class="i"><use href="#i-chevl"/></svg></button>
          <button type="button" data-nav="1" aria-label="Próximo"><svg class="i"><use href="#i-chevr"/></svg></button>
        </div>
        <button class="btn ghost" type="button" data-go="start"><svg class="i"><use href="#i-plane"/></svg>Ida</button>
      </div>
      <h2 class="period" id="period" aria-live="polite"></h2>
      <div class="seg" role="group" aria-label="Visão" id="views">
        <button type="button" data-view="month">Mês</button>
        <button type="button" data-view="week">Semana</button>
        <button type="button" data-view="day">Dia</button>
        <button type="button" data-view="list">Lista</button>
      </div>
    </div>

    {{-- barra 2: filtros --}}
    <div class="cal-filters">
      <label class="search"><svg class="i"><use href="#i-buscar"/></svg><span class="sr">Buscar no roteiro</span><input type="search" id="fq" placeholder="Buscar evento"></label>
      <span class="fsep" aria-hidden="true"></span>
      <div class="kchips" id="fkinds" role="group" aria-label="Filtrar por tipo">
        <span class="flabel">Tipo</span>
        @foreach (Item::KINDS as $k => [$label, $color])
          <button type="button" data-kind="{{ $k }}" aria-pressed="false" style="--k:{{ $color }}"><i></i>{{ $label }}</button>
        @endforeach
      </div>
      <span class="fsep" aria-hidden="true"></span>
      <label class="tier-filter"><span class="sr">Prioridade</span>
        <select id="ftier">
          <option value="*">Todas as prioridades</option>
          @foreach (Item::TIERS as $t => [$label])<option value="{{ $t }}">{{ $label }}</option>@endforeach
        </select>
      </label>
    </div>
    <div class="active-filters" id="active" hidden></div>

    <div class="cal-body">
      <aside class="unsched" id="unsched" aria-label="Cards sem dia">
        <h3>Sem dia <b id="unN">0</b></h3>
        <p class="hint">{{ $canEdit ? 'Arraste para o calendário.' : 'Cards ainda fora do roteiro.' }}</p>
        <div class="un-list" id="unList"></div>
      </aside>
      <div class="cal-main" id="calMain"></div>
    </div>
  </section>

  <div class="tip" id="tip" role="tooltip" hidden></div>

  {{-- Exportar PDF: o usuário escolhe o que entra --}}
  @php $dayOpts = collect($trip->days())->map(fn ($d, $n) => 'Dia '.$n.($d ? ' · '.$d->locale('pt_BR')->translatedFormat('d/m') : '')); @endphp
  <dialog id="pdfD" class="pdf-dialog">
    <form method="GET" action="{{ route('roteiro.pdf') }}" target="_blank" id="pdfF">
      <div class="dh">
        <span class="ic"><svg class="i"><use href="#i-download"/></svg></span>
        <div><h3>Exportar roteiro em PDF</h3><p>Escolha o período e o que vai aparecer no documento.</p></div>
        <button class="x" type="button" data-close aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button>
      </div>
      <div class="db pdf-grid">
        <div class="pdf-col">
        <div class="presets" role="group" aria-label="Modelos prontos">
          <span class="hint">Modelos:</span>
          <button type="button" data-preset="full">Completo</button>
          <button type="button" data-preset="short">Resumido</button>
          <button type="button" data-preset="pocket">Só horários</button>
        </div>

        <fieldset class="sec"><legend><span class="n">1</span>Período</legend>
          <label class="f">Do dia<select name="from">@foreach ($dayOpts as $n => $l)<option value="{{ $n }}">{{ $l }}</option>@endforeach</select></label>
          <label class="f">Até o dia<select name="to">@foreach ($dayOpts as $n => $l)<option value="{{ $n }}" @selected($loop->last)>{{ $l }}</option>@endforeach</select></label>
        </fieldset>

        <fieldset class="sec"><legend><span class="n">3</span>Organização</legend>
          <label class="opt w"><input type="radio" name="layout" value="flow" checked><span><b>Contínuo</b><small>Os dias seguem um depois do outro. Economiza papel.</small></span></label>
          <label class="opt w"><input type="radio" name="layout" value="page"><span><b>Um dia por página</b><small>Cada dia começa numa folha nova. Bom para levar na viagem.</small></span></label>
          <label class="tgl w"><input type="checkbox" id="pdfUseFilters"><span></span>Usar os filtros atuais da página <small class="hint" id="pdfFilterInfo"></small></label>
          <div id="pdfFilterFields" hidden></div>
        </fieldset>
        </div>
        <div class="pdf-col">
        <fieldset class="sec show-list"><legend><span class="n">2</span>O que mostrar</legend>
          @foreach (['cover' => 'Capa com resumo da viagem', 'time' => 'Horários', 'city' => 'Cidade de cada evento', 'cost' => 'Custos', 'totals' => 'Total de custo por dia', 'status' => 'Situação (reservado ou não)', 'notes' => 'Notas', 'links' => 'Links (saiba mais e compra)', 'free' => 'Dias livres', 'unscheduled' => 'Cards ainda sem dia'] as $k => $label)
            <label class="tgl"><input type="checkbox" name="show[]" value="{{ $k }}" @checked(! in_array($k, ['links', 'free']))><span></span>{{ $label }}</label>
          @endforeach
        </fieldset>

        </div>
      </div>
      <div class="df">
        <span class="hint">Abre numa nova aba: escolha “Salvar como PDF”.</span>
        <span class="sp"></span>
        <button class="btn ghost" type="button" data-close>Cancelar</button>
        <button class="btn sun" type="submit"><svg class="i"><use href="#i-download"/></svg>Gerar PDF</button>
      </div>
    </form>
  </dialog>

  @if ($canEdit)@include('partials.item-dialog')@endif

  <script>
    window.GW_ITIN = {{ Illuminate\Support\Js::from([
        'items' => $items,
        'start' => $trip->start_date?->toDateString(),
        'days' => count($trip->days()),
        'canEdit' => $canEdit,
        'schedule' => url('itens'),
        'cur' => $trip->cur_code,
        'kinds' => Item::KINDS,
        'tiers' => Item::TIERS,
    ]) }};
  </script>
@endif
@endsection

@push('js')<script src="{{ asset('js/item-dialog.js') }}"></script><script src="{{ asset('js/itinerary.js') }}"></script>@endpush
