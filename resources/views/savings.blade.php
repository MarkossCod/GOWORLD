@extends('layouts.app')
@section('title', 'Cofrinho')
@push('css')<link rel="stylesheet" href="{{ asset('css/savings.css') }}">@endpush
@use('App\Models\Item')

@section('content')
@if (! $trip)
  <div class="card empty">
    <img src="{{ asset('img/logo-globe.png') }}" alt="">
    <h2>Crie uma viagem primeiro</h2>
    <p>O cofrinho junta o dinheiro de uma viagem, com meta e reserva para imprevistos.</p>
    <button class="btn" type="button" data-trip-new>Nova viagem</button>
  </div>
@else
@php
  $brl = fn ($v) => 'R$ '.number_format((float) $v, 0, ',', '.');
  $d = fn ($date, $f) => $date ? ucfirst($date->locale('pt_BR')->translatedFormat($f)) : null;
  $s = $trip->start_date; $e = $trip->end_date;
  $left = $trip->daysLeft();
  $days = $s && $e ? $s->diffInDays($e) + 1 : null;
  $first = $trip->deposits->min('date');
  $from = $first ?? \Carbon\CarbonImmutable::today();
  $pos = $s ? max(0, min(100, round($from->diffInDays(\Carbon\CarbonImmutable::today(), false) / max(1, $from->diffInDays($s)) * 100))) : 0;
  $palette = ['#1644b0', '#ff6b4a', '#0fb5a2', '#7c5cff', '#ec4899', '#f5a524', '#0063d8'];
  $color = fn ($s) => $palette[abs(crc32((string) $s)) % count($palette)];
  $initials = fn ($s) => mb_strtoupper(collect(preg_split('/\s+/', trim($s ?: '?')))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) ?: '?';
@endphp

<div class="page-head">
  <div>
    <h1>Cofrinho · {{ $trip->title() }}</h1>
    <p>A meta soma os custos dos cards mais {{ rtrim(rtrim(number_format($trip->reserve, 1, ',', ''), '0'), ',') }}% de reserva para imprevistos{{ $trip->goal ? ', ou usa a meta fixa definida na viagem' : '' }}.</p>
  </div>
  @if ($canEdit)<button class="btn" type="button" data-dep-new><svg class="i"><use href="#i-plus"/></svg>Novo depósito</button>@endif
</div>

{{-- faixa com os dados da viagem --}}
<div class="tstrip">
  <div class="ts hl"><span class="ic"><svg class="i"><use href="#i-plane"/></svg></span><div><small>Embarque em</small><b>{{ $left === null ? 'Defina a data' : ($left < 0 ? 'Viagem feita' : ($left === 0 ? 'Hoje!' : $left.' dias')) }}</b></div></div>
  <div class="ts"><span class="ic" style="--c:#3b82f6"><svg class="i"><use href="#i-cal"/></svg></span><div><small>Ida</small><b>{{ $s ? $d($s, 'D, d M Y') : '—' }}</b></div></div>
  <div class="ts"><span class="ic" style="--c:#7c5cff"><svg class="i"><use href="#i-cal"/></svg></span><div><small>Volta</small><b>{{ $e ? $d($e, 'D, d M Y') : '—' }}</b></div></div>
  <div class="ts"><span class="ic" style="--c:#0fb5a2"><svg class="i"><use href="#i-hotel"/></svg></span><div><small>Duração</small><b>{{ $days ? $days.' dias · '.($days - 1).' noites' : '—' }}</b></div></div>
  <div class="ts"><span class="ic" style="--c:#f5a524"><svg class="i"><use href="#i-cofrinho"/></svg></span><div><small>Meses para juntar</small><b>{{ $months ? $months.' '.($months > 1 ? 'meses' : 'mês') : '—' }}</b></div></div>
  @if ($s)
    <div class="tsbar">
      <div class="rw"><span>{{ $first ? '1º depósito · '.$d($first, 'd M') : 'Hoje' }}</span><span>Embarque · {{ $d($s, 'd M') }}</span></div>
      <div class="track"><i style="width:{{ $pos }}%"></i><em style="left:{{ $pos }}%"></em></div>
      <p>Vocês já percorreram <b>{{ $pos }}%</b> do caminho até o embarque</p>
    </div>
  @endif
</div>

@if ($missingRate)
  <div class="alert"><svg class="i"><use href="#i-cofrinho"/></svg>Há custos em {{ $trip->cur_code }} sem câmbio: eles contam R$ 0 na meta. <button type="button" class="lnk" data-trip-edit-open>Informe o câmbio em Editar viagem</button></div>
@endif

<div class="cof">
  {{-- carteira --}}
  <div class="card bal">
    <div class="lab"><span>Guardado até agora</span>@if($thisMonth)<span class="pill">+{{ $brl($thisMonth) }} este mês</span>@endif</div>
    <div class="walwrap">
      <svg class="wal" id="wal" viewBox="0 0 280 220" role="img" aria-label="Carteira {{ $m['pct'] }}% cheia" data-pct="{{ $m['pct'] }}">
        <defs>
          <clipPath id="walClip"><rect x="26" y="84" width="208" height="112" rx="20"/></clipPath>
          <linearGradient id="walFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffe14d"/><stop offset="1" stop-color="#ffc400"/></linearGradient>
          <linearGradient id="bill" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#5ee38b"/><stop offset="1" stop-color="#22c55e"/></linearGradient>
        </defs>
        <ellipse cx="136" cy="210" rx="104" ry="7" fill="#131c45" opacity=".07"/>
        <rect x="26" y="62" width="208" height="134" rx="20" fill="#0f3289"/>
        <g id="bills">
          <g><rect x="50" y="26" width="150" height="78" rx="8" fill="url(#bill)" stroke="#16a34a" stroke-width="3" transform="rotate(-7 125 65)"/><circle cx="122" cy="62" r="16" fill="none" stroke="#fff" stroke-width="3" transform="rotate(-7 125 65)" opacity=".8"/></g>
          <g><rect x="70" y="20" width="150" height="78" rx="8" fill="url(#bill)" stroke="#16a34a" stroke-width="3" transform="rotate(5 145 59)"/><text x="145" y="66" text-anchor="middle" font-size="24" font-weight="800" fill="#fff" transform="rotate(5 145 59)" font-family="Inter,sans-serif">R$</text></g>
          <g><circle cx="206" cy="44" r="17" fill="#ffd400" stroke="#d9a800" stroke-width="3"/><text x="206" y="51" text-anchor="middle" font-size="18" font-weight="800" fill="#131c45" font-family="Inter,sans-serif">$</text></g>
        </g>
        <rect x="26" y="84" width="208" height="112" rx="20" fill="#dbe6fb"/>
        <g clip-path="url(#walClip)"><g id="walLiq" style="transform:translateY(112px)"><rect x="20" y="84" width="220" height="130" fill="url(#walFill)"/><rect x="20" y="84" width="220" height="5" fill="#fff" opacity=".45"/></g></g>
        <rect x="34" y="92" width="192" height="96" rx="14" fill="none" stroke="#fff" stroke-width="2" stroke-dasharray="6 6" opacity=".7"/>
        <rect x="26" y="84" width="208" height="112" rx="20" fill="none" stroke="#1644b0" stroke-width="3.5"/>
        <path d="M234 112h-38a16 16 0 0 0 0 32h38" fill="#1644b0"/><circle cx="200" cy="128" r="7" fill="#ffd400" stroke="#d9a800" stroke-width="2"/>
        <rect x="58" y="114" width="112" height="50" rx="25" fill="#fff" opacity=".95"/>
        <text id="walPct" x="114" y="148" text-anchor="middle" font-size="30" font-weight="800" fill="#131c45" font-family="Plus Jakarta Sans,Inter,sans-serif">0%</text>
      </svg>
      <div class="pigtx"><div class="big">{{ $brl($m['saved']) }}</div><p class="hint">{{ $m['pct'] }}% de {{ $brl($m['goal']) }}{{ $trip->goal ? ' (meta fixa)' : '' }}</p></div>
    </div>
    <div class="acc">
      <span class="ic"><svg class="i"><use href="#i-target"/></svg></span>
      <div><b>{{ $m['goal'] <= 0 ? 'Sem meta ainda' : ($m['rest'] > 0 ? 'Faltam '.$brl($m['rest']) : 'Meta batida!') }}</b>
        <small>{{ $m['goal'] <= 0 ? 'Coloque custos nos cards ou uma meta fixa na viagem' : ($m['rest'] > 0 ? ($months ? $brl($perMonth).' por mês até a ida ('.$months.' '.($months > 1 ? 'meses' : 'mês').')' : 'Defina a data de ida para ver o valor por mês') : 'Agora é só aproveitar') }}</small></div>
      @if ($canEdit)<button class="btn icon" type="button" data-dep-new aria-label="Novo depósito"><svg class="i"><use href="#i-plus"/></svg></button>@endif
    </div>
  </div>

  {{-- gráfico --}}
  <div class="card flow">
    <div class="ch"><h3>Evolução do cofrinho</h3>
      <div class="seg" id="range" role="group" aria-label="Período do gráfico"><button type="button" data-r="3">3 meses</button><button type="button" data-r="6">6 meses</button><button type="button" data-r="0" aria-pressed="true">Tudo</button></div>
    </div>
    <div class="legend"><div><span><i style="background:var(--blue)"></i>Guardado</span><b>{{ $brl($m['saved']) }}</b></div><div><span><i style="background:var(--sun)"></i>Meta</span><b>{{ $brl($m['goal']) }}</b></div></div>
    <svg id="chart" role="img" aria-label="Evolução do valor guardado"></svg>
  </div>

  {{-- depósitos --}}
  <div class="card">
    <div class="ch"><h3>Depósitos recentes</h3>@if($trip->deposits->count() > 5)<button class="lnk" type="button" id="depAll" aria-expanded="false">Ver todos ({{ $trip->deposits->count() }})</button>@endif</div>
    <ul class="act" id="deps">
      @forelse ($trip->deposits as $dep)
        <li @if($loop->index >= 5) class="more" @endif>
          <span class="ic" style="background:{{ $color($dep->who ?: '?') }}">{{ $initials($dep->who) }}</span>
          <div><b>{{ $dep->note ?: 'Depósito' }}</b><small>{{ $dep->who ?: 'Sem nome' }} · {{ $d($dep->date, 'd M Y') }}</small></div>
          <span class="amt">+{{ $brl($dep->amount) }}</span>
          @if ($canEdit)
            <form method="POST" action="{{ route('deposits.destroy', $dep) }}" class="del-dep">@csrf @method('DELETE')
              <button class="x" type="submit" aria-label="Apagar depósito" title="Apagar"><svg class="i"><use href="#i-trash"/></svg></button>
            </form>
          @endif
        </li>
      @empty
        <li class="none"><div><b>Nenhum depósito ainda</b><small>O primeiro é o mais gostoso.</small></div></li>
      @endforelse
    </ul>
  </div>

  {{-- para onde vai o dinheiro --}}
  <div class="card">
    <div class="ch"><h3>Para onde vai o dinheiro</h3><span class="hint">{{ $brl($perPerson) }} por pessoa</span></div>
    @php $tot = array_sum($split) ?: 1; @endphp
    @forelse ($split as $k => $v)
      @php [$label, $c] = $k === '_reserve' ? ['Reserva', '#8a93a8'] : (Item::KINDS[$k] ?? Item::KINDS['other']); $pc = round($v / $tot * 100); @endphp
      <div class="goal">
        <div class="r1"><span class="ic" style="--c:{{ $c }}"><svg class="i"><use href="#i-{{ $k === '_reserve' ? 'cofrinho' : (['place' => 'pin', 'tour' => 'roteiro', 'hotel' => 'hotel', 'food' => 'food', 'move' => 'plane', 'shop' => 'shop'][$k] ?? 'cards') }}"/></svg></span><div>{{ $label }}</div><em>{{ $pc }}%</em></div>
        <div class="meter"><i style="width:{{ $pc }}%;background:{{ $c }}"></i></div>
        <div class="r2"><b>{{ $brl($v) }}</b><span>de {{ $brl($tot) }}</span></div>
      </div>
    @empty
      <p class="hint">Coloque custos nos cards do <a href="{{ route('quadro') }}">quadro</a> para ver a divisão.</p>
    @endforelse
  </div>
</div>

@if ($canEdit)
  @php $reopen = $errors->any() && old('_form') === 'dep'; @endphp
  <dialog id="depD" @if($reopen) data-reopen @endif>
    <form method="POST" action="{{ route('deposits.store', $trip) }}">
      @csrf <input type="hidden" name="_form" value="dep">
      <div class="dh">
        <span class="ic" style="background:#16a34a;color:#fff"><svg class="i"><use href="#i-plus"/></svg></span>
        <div><h3>Novo depósito</h3><p>Quanto entrou no cofrinho.</p></div>
        <button class="x" type="button" data-close aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button>
      </div>
      <div class="db">
        @if ($reopen)<p class="err" role="alert">{{ $errors->first() }}</p>@endif
        <fieldset class="sec"><legend><span class="n">1</span>Depósito</legend>
          <label class="f">Valor (R$)<input type="number" name="amount" min="0.01" step="0.01" required inputmode="decimal" placeholder="200,00" value="{{ old('amount') }}"></label>
          <label class="f">Data<input type="date" name="date" required value="{{ old('date', now()->toDateString()) }}"></label>
          <label class="f">Quem guardou<input name="who" maxlength="40" value="{{ old('who', auth()->user()->name) }}" placeholder="Ex.: Markin"></label>
          <label class="f">Observação<input name="note" maxlength="120" value="{{ old('note') }}" placeholder="Ex.: 13º salário"></label>
        </fieldset>
      </div>
      <div class="df"><span class="sp"></span><button class="btn ghost" type="button" data-close>Cancelar</button><button class="btn sun" type="submit">Guardar</button></div>
    </form>
  </dialog>
@endif

<script>
  window.GW_COF = {{ Illuminate\Support\Js::from([
      'goal' => round($m['goal'], 2),
      'deps' => $trip->deposits->map(fn ($x) => ['date' => $x->date->toDateString(), 'amount' => $x->amount])->values(),
  ]) }};
</script>
@endif
@endsection

@push('js')<script src="{{ asset('js/savings.js') }}"></script>@endpush
