@use('App\Models\Item')
@php
  $d = fn ($date, $f) => $date?->locale('pt_BR')->translatedFormat($f);
  $hhmm = fn ($t) => $t ? substr($t, 0, 5) : null;
  $brl = fn ($v) => 'R$ '.number_format((float) $v, 0, ',', '.');
  $cost = function ($it) use ($trip, $brl) {
      if (! $it->cost) return null;
      $v = $brl($it->costBrl($trip->rate));
      return $it->cur === 'LOCAL' ? $trip->cur_code.' '.number_format($it->cost, 0, ',', '.').($trip->rate ? ' · '.$v : '') : $v;
  };
  $all = collect($schedule)->flatMap(fn ($s) => $s['items']);
  $total = $all->sum(fn ($i) => $i->costBrl($trip->rate));
  $cities = $all->pluck('city')->filter()->unique()->values();
  [$from, $to, $count] = $range;
  $start = $trip->days()[$from] ?? null; $end = $trip->days()[$to] ?? null;
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>Roteiro - {{ $trip->title() }} - GoWorld</title>
<link rel="icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@800&family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/print.css') }}">
</head>
<body>
@include('partials.icons')

{{-- barra que só aparece na tela --}}
<div class="bar no-print">
  <span><b>Prévia do PDF</b> · na janela de impressão, escolha <b>“Salvar como PDF”</b>.</span>
  <span class="sp"></span>
  <button type="button" class="b ghost" onclick="window.close()">Fechar</button>
  <button type="button" class="b" onclick="window.print()"><svg class="i"><use href="#i-download"/></svg>Salvar como PDF</button>
</div>

<main class="doc">
  {{-- cabeçalho --}}
  <header class="cover {{ isset($show['cover']) ? '' : 'slim' }}">
    <div class="brand"><img src="{{ asset('img/logo-globe.png') }}" alt=""><span>GoWorld</span></div>
    <div class="title">
      <small>Roteiro de viagem</small>
      <h1>{{ $trip->title() }}</h1>
      <p>
        {{ $trip->countryName() }}
        @if ($start) · {{ $d($start, 'd \d\e F') }}{{ $end && $end != $start ? ' a '.$d($end, 'd \d\e F \d\e Y') : '' }}@endif
        · {{ $trip->people }} {{ $trip->people === 1 ? 'viajante' : 'viajantes' }}
      </p>
    </div>
    @if (isset($show['cover']))
      <div class="stats">
        <div><small>Dias</small><b>{{ $to - $from + 1 }}{{ $to - $from + 1 < $count ? ' de '.$count : '' }}</b></div>
        <div><small>Eventos</small><b>{{ $all->count() }}</b></div>
        <div><small>Cidades</small><b>{{ $cities->count() ?: '—' }}</b></div>
        @if (isset($show['cost']))<div class="hl"><small>Custo previsto</small><b>{{ $brl($total) }}</b></div>@endif
      </div>
      @if ($cities->isNotEmpty())
        <div class="route"><small>Rota</small>@foreach ($cities as $i => $c)@if($i)<i>→</i>@endif<span>{{ $c }}</span>@endforeach</div>
      @endif
      @if ($filtered)<p class="note">Este PDF mostra só os eventos dos filtros escolhidos na página Roteiro.</p>@endif
    @endif
  </header>

  {{-- dias --}}
  @forelse ($schedule as $n => $day)
    <section class="day {{ $layout === 'page' && ! $loop->first ? 'break' : '' }}">
      <header>
        <span class="num">Dia {{ $n }}</span>
        <h2>{{ $day['date'] ? ucfirst($d($day['date'], 'l, d \d\e F')) : 'Sem data definida' }}</h2>
        @if ($day['cities']->isNotEmpty())<span class="cities"><svg class="i"><use href="#i-pin"/></svg>{{ $day['cities']->implode(' · ') }}</span>@endif
        @if (isset($show['totals']) && isset($show['cost']) && $day['items']->isNotEmpty())<span class="dtotal">{{ $brl($day['items']->sum(fn ($i) => $i->costBrl($trip->rate))) }}</span>@endif
      </header>

      @if ($day['items']->isEmpty())
        <p class="free">Dia livre — nada planejado.</p>
      @else
        <table>
          <thead><tr>
            @if (isset($show['time']))<th class="c-time">Horário</th>@endif
            <th>Evento</th>
            @if (isset($show['cost']))<th class="c-cost">Custo</th>@endif
          </tr></thead>
          <tbody>
            @foreach ($day['items'] as $it)
              @php [$kLabel, $kColor] = Item::KINDS[$it->kind] ?? Item::KINDS['other']; @endphp
              <tr style="--k:{{ $kColor }}">
                @if (isset($show['time']))
                  <td class="c-time">@if($it->time)<b>{{ $hhmm($it->time) }}</b>@if($it->end_time)<small>até {{ $hhmm($it->end_time) }}</small>@endif @else<small>Dia todo</small>@endif</td>
                @endif
                <td class="c-ev">
                  <div class="ev-top">
                    <span class="kind">{{ $kLabel }}</span>
                    <b>{{ $it->name }}</b>
                    @if (isset($show['status']))
                      @if ($it->ok)<span class="st ok">✓ Reservado</span>@elseif($it->onsite)<span class="st site">Compra no local</span>@else<span class="st todo">A reservar</span>@endif
                    @endif
                  </div>
                  @if (isset($show['city']) && $it->city)<div class="meta"><svg class="i"><use href="#i-pin"/></svg>{{ $it->city }}</div>@endif
                  @if (isset($show['notes']) && $it->notes)<p class="notes">{{ $it->notes }}</p>@endif
                  @if (isset($show['links']) && ($it->link || $it->buy))
                    <div class="links">
                      @if ($it->link)<span>Saiba mais: <a href="{{ $it->link }}">{{ \Illuminate\Support\Str::limit(preg_replace('#^https://(www\.)?#', '', $it->link), 60) }}</a></span>@endif
                      @if ($it->buy)<span>Compra: <a href="{{ $it->buy }}">{{ \Illuminate\Support\Str::limit(preg_replace('#^https://(www\.)?#', '', $it->buy), 60) }}</a></span>@endif
                    </div>
                  @endif
                </td>
                @if (isset($show['cost']))<td class="c-cost">{{ $cost($it) ?? '—' }}</td>@endif
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </section>
  @empty
    <p class="free">Nenhum evento no período escolhido.</p>
  @endforelse

  {{-- cards sem dia --}}
  @if ($unscheduled->isNotEmpty())
    <section class="day extra {{ $layout === 'page' ? 'break' : '' }}">
      <header><span class="num alt">Extra</span><h2>Ainda sem dia no roteiro</h2></header>
      <ul class="unsched">
        @foreach ($unscheduled as $it)
          @php [$kLabel, $kColor] = Item::KINDS[$it->kind] ?? Item::KINDS['other']; @endphp
          <li style="--k:{{ $kColor }}"><span class="kind">{{ $kLabel }}</span><b>{{ $it->name }}</b>@if(isset($show['city']) && $it->city)<small>{{ $it->city }}</small>@endif @if(isset($show['cost']) && $cost($it))<em>{{ $cost($it) }}</em>@endif</li>
        @endforeach
      </ul>
    </section>
  @endif

  <footer class="foot">
    <img src="{{ asset('img/logo-globe.png') }}" alt=""> Gerado pelo GoWorld em {{ now()->locale('pt_BR')->translatedFormat('d/m/Y \à\s H:i') }}
  </footer>
</main>

<script>
// Abre a janela de impressão sozinho depois que as fontes e a logo carregarem
// (?prever=1 só mostra a prévia, sem abrir a impressão)
if (!new URLSearchParams(location.search).has('prever')) addEventListener('load', () => document.fonts.ready.then(() => setTimeout(() => window.print(), 300)));
</script>
</body>
</html>
