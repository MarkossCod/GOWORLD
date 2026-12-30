@extends('layouts.app')
@section('title', 'Tarefas')
@push('css')<link rel="stylesheet" href="{{ asset('css/tasks.css') }}">@endpush

@section('content')
@if (! $trip)
  <div class="card empty">
    <img src="{{ asset('img/logo-globe.png') }}" alt="">
    <h2>Crie uma viagem primeiro</h2>
    <p>As tarefas são organizadas em fases contadas a partir da data de ida.</p>
    <button class="btn" type="button" data-trip-new>Nova viagem</button>
  </div>
@else
@php
  $total = collect($phases)->sum(fn ($p) => count($p['items']));
  $done = collect($phases)->sum('doneCount');
  $pct = $total ? round($done / $total * 100) : 0;
  $now = collect($phases)->first(fn ($p) => $p['status'] === 'late') ?? collect($phases)->first(fn ($p) => $p['status'] === 'current');
  $left = $trip->daysLeft();
  $fmt = fn ($d) => $d->locale('pt_BR')->translatedFormat('d M');
  $badge = ['done' => 'Feita', 'current' => 'Agora', 'late' => 'Atrasada', 'future' => 'Em breve'];
@endphp

<div class="page-head">
  <div>
    <h1>Tarefas até o embarque · {{ $trip->title() }}</h1>
    <p>Fases contadas a partir da data de ida. Marque o que já foi feito: fica salvo para todos que participam da viagem.</p>
  </div>
</div>

<div class="tk-top">
  <div class="card tk-prog {{ $pct === 100 ? 'full' : '' }}" id="tkProg">
    <div class="ringw"><svg class="ring" viewBox="0 0 120 120" aria-hidden="true">
      <circle cx="60" cy="60" r="52" class="bg"/>
      <circle cx="60" cy="60" r="52" class="fg" id="ring" pathLength="100" style="stroke-dashoffset:{{ 100 - $pct }}"/>
    </svg>
    <div class="ringtx"><b id="pct">{{ $pct }}%</b><small>concluído</small></div></div>
    <div class="tx">
      <div class="tx-top">
        <h3>Checklist da viagem</h3>
        <span class="ok" id="tkOk">Tudo pronto!</span>
      </div>
      <ul class="info">
        <li><span class="ii"><svg class="i"><use href="#i-tarefas"/></svg></span><span><b id="cnt">{{ $done }}</b> de {{ $total }} tarefas feitas</span></li>
        <li><span class="ii sun"><svg class="i"><use href="#i-plane"/></svg></span><span>{{ $left === null ? 'Defina a data de ida' : ($left < 0 ? 'A viagem já aconteceu' : ($left === 0 ? 'Embarque hoje!' : 'Faltam '.$left.' dias para o embarque')) }}</span></li>
      </ul>
    </div>
  </div>
  <div class="card tk-now {{ $now['status'] ?? 'calm' }}">
    <span class="ic"><svg class="i"><use href="#i-{{ $now ? 'clock' : 'star' }}"/></svg></span>
    <div>
      @if ($now)
        <small>{{ $now['status'] === 'late' ? 'Fase atrasada' : 'Fase de agora' }}</small>
        <h3>{{ $now['title'] }}</h3>
        <p>{{ count($now['items']) - $now['doneCount'] }} {{ count($now['items']) - $now['doneCount'] === 1 ? 'tarefa pendente' : 'tarefas pendentes' }}{{ $now['to'] ? ' · até '.$fmt($now['to']) : '' }}</p>
        <a class="lnk" href="#fase-{{ array_search($now, $phases, true) }}">Ver tarefas</a>
      @elseif (! $trip->start_date)
        <small>Sem data de ida</small><h3>Fases sem período</h3>
        <p>Você já pode ir marcando o que fez.</p>
        @if ($canEdit)<button class="lnk" type="button" onclick="document.querySelector('[data-trip-edit]')?.click()">Definir a data em Editar viagem</button>@endif
      @else
        <small>Tudo em dia</small><h3>Nada pendente agora</h3><p>As próximas fases aparecem conforme a data chega.</p>
      @endif
    </div>
  </div>
</div>

<ol class="phases">
  @foreach ($phases as $p => $ph)
    <li class="ph {{ $ph['status'] }}" id="fase-{{ $p }}" data-timing="{{ $ph['timing'] }}" style="--d:{{ $p * 50 }}ms">
      <div class="card">
        <header>
          <div>
            <h3>{{ $ph['title'] }}</h3>
            <small>{{ $ph['from'] ? 'de '.$fmt($ph['from']).' a '.$fmt($ph['to']) : 'Sem período: defina a data de ida' }}</small>
            @if ($ph['length'])<span class="days"><svg class="i"><use href="#i-clock"/></svg>{{ $ph['length'] }} para fazer</span>@endif
          </div>
          <span class="bdg" data-badge>{{ $badge[$ph['status']] }}</span>
        </header>
        <div class="mini"><i data-bar style="width:{{ round($ph['doneCount'] / count($ph['items']) * 100) }}%"></i></div>
        <ul class="tasks">
          @foreach ($ph['items'] as $t)
            <li>
              <input type="checkbox" id="t{{ $t['key'] }}" class="task-checkbox" value="{{ $t['key'] }}" @checked($t['done']) @disabled(! $canEdit)>
              <label for="t{{ $t['key'] }}" class="checkbox-label">
                <span class="checkbox-box">
                  <span class="checkbox-fill"></span>
                  <span class="checkmark"><svg viewBox="0 0 24 24" class="check-icon"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span>
                  <span class="success-ripple"></span>
                </span>
                <span class="checkbox-text"><span>{{ $t['text'] }}</span></span>
              </label>
            </li>
          @endforeach
        </ul>
      </div>
    </li>
  @endforeach
</ol>
@if (! $canEdit)<p class="hint">Você só pode ver esta viagem; quem edita marca as tarefas.</p>@endif

<script>window.GW_TASKS = {{ Illuminate\Support\Js::from(['url' => route('tasks.toggle', $trip), 'total' => $total]) }};</script>
@endif
@endsection

@push('js')<script src="{{ asset('js/tasks.js') }}"></script>@endpush
