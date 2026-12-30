@extends('layouts.app')
@section('title', 'Início')
@push('css')<link rel="stylesheet" href="{{ asset('css/home.css') }}">@endpush

@php
  $brl = fn ($v) => 'R$ '.number_format((float) $v, 0, ',', '.');
  $fmt = fn ($d) => $d?->locale('pt_BR')->translatedFormat('d \d\e M');
  // Entrada em cascata de cada peça (mesma ideia do revealStyle do Brusha)
  $in = fn ($delay, $y = 16, $s = 1, $dur = .75) => "--lm-delay:{$delay}s;--lm-y:{$y}px;--lm-s:{$s};--lm-dur:{$dur}s";
  $leaf = fn ($len, $half) => sprintf('M0 0 C %1$s %2$s %3$s %4$s 0 %5$s C %6$s %4$s %7$s %2$s 0 0 Z',
      $half * 1.25, -$len * .2, $half * 1.1, -$len * .95, -$len, -$half * 1.1, -$half * 1.25);
  $wave = fn ($x, $y, $cycles) => "M$x $y q 20 -5 40 0 ".str_repeat('t 40 0 ', $cycles * 2 - 1);

  $hills = [
    ['M-720 457 L -720 300 C -560 286, -380 298, -240 290 C -180 270, -80 258, -10 276 C 50 292, 100 318, 120 360 L 130 457 Z', -720, 130, 258, 457],
    ['M92 457 C 96 360, 128 282, 196 258 C 236 244, 268 262, 300 250 C 352 230, 392 214, 446 228 C 508 244, 548 290, 556 352 C 562 400, 560 430, 560 457 Z', 92, 560, 214, 457],
    ['M700 457 C 706 360, 760 300, 840 284 C 900 272, 950 262, 1010 250 C 1060 240, 1100 238, 1140 238 C 1200 236, 1300 220, 1350 226 C 1400 232, 1424 250, 1440 262 L 2140 262 L 2140 457 Z', 700, 2140, 220, 457],
    ['M1288 457 C 1292 380, 1330 330, 1384 322 C 1404 320, 1418 324, 1424 328 L 2140 330 V457 Z', 1288, 2140, 320, 457],
  ];
  // Folhas largas: [x, y, ângulo, comprimento, meia-largura, cor]
  $plants = [
    [300, 430, -38, 170, 46, '#2f6b44'], [330, 430, -12, 205, 52, '#428458'], [362, 430, 14, 180, 48, '#28633c'],
    [392, 432, 40, 140, 42, '#4f9466'], [270, 432, -62, 120, 38, '#4f9466'],
    [1120, 430, -36, 150, 44, '#28633c'], [1150, 430, -8, 185, 50, '#428458'], [1180, 432, 22, 160, 46, '#2f6b44'], [1210, 434, 50, 120, 40, '#4f9466'],
    [-90, 470, 8, 196, 50, '#28633c'], [-10, 470, 34, 150, 44, '#428458'], [176, 470, -34, 132, 50, '#28633c'],
    [1352, 470, -28, 120, 48, '#28633c'], [1420, 470, 22, 116, 46, '#2f6b44'],
  ];
  $sunPts = collect(range(0, 17))->map(function ($i) {
      $r = $i % 2 ? 54 : [104, 92, 108, 96, 102, 90, 106, 98, 94][$i / 2];
      $a = $i / 18 * M_PI * 2 - M_PI / 2;
      return round(118 + cos($a) * $r, 1).','.round(96 + sin($a) * $r, 1);
  })->implode(' ');
  $daisy = function ($cx, $cy, $petals, $len, $half, $core) {
      $p = "M0 0 C $half ".(-$len * .3)." $half ".(-$len * .85)." 0 ".(-$len).' C '.(-$half).' '.(-$len * .85).' '.(-$half).' '.(-$len * .3).' 0 0 Z';
      $out = "<g transform=\"translate($cx $cy)\" class=\"pop lm-touch\">";
      for ($i = 0; $i < $petals; $i++) {
          $out .= '<path d="'.$p.'" transform="rotate('.(360 / $petals * $i + 12).')" fill="#fff" stroke="#e6e3da" stroke-width="1.5"/>';
      }
      return $out."<circle r=\"$core\" fill=\"#ffd400\"/><circle r=\"".($core * .45).'" cx="'.(-$core * .2).'" cy="'.(-$core * .2).'" fill="#ffe873"/></g>';
  };

  if ($trip) {
      $title = $trip->title();
      $nights = $trip->nights();
      $left = $trip->daysLeft();
  }
@endphp

@section('content')
<section class="lm-card lm-grain">
  <div class="lm-copy lm-pad-x">
    @if ($trip)
      <span class="lm-kicker lm-enter" style="{{ $in(.05, 8) }}"><b>{{ $trip->country }}</b>{{ $trip->countryName() }} · {{ $trip->cur_code }}@if($trip->rate) · 1 {{ $trip->cur_code }} = R$ {{ number_format($trip->rate, 2, ',', '.') }}@endif</span>
      <h1 class="lm-headline" @if(mb_strlen($title) > 11) style="font-size:calc(var(--fs,1) * min(9cqw, 6.4 * var(--u)))" @endif>
        <span><span class="lm-enter" style="display:block;{{ $in(.1, 0) }};--lm-y:100%">Partiu</span></span>
        <span><span class="lm-enter" style="display:block;{{ $in(.18, 0) }};--lm-y:100%">{{ $title }}</span></span>
      </h1>
      <p class="lm-description lm-enter" style="{{ $in(.3) }}">
        @if ($trip->start_date)
          <b>{{ $fmt($trip->start_date) }}</b>@if($trip->end_date) a <b>{{ $fmt($trip->end_date) }}</b> · {{ $nights + 1 }} dias e {{ $nights }} {{ $nights === 1 ? 'noite' : 'noites' }}@endif
          · {{ $trip->people }} {{ $trip->people === 1 ? 'viajante' : 'viajantes' }}.
          @if ($left > 0) Faltam <b>{{ $left }} dias</b> para o embarque. @elseif ($left === 0) <b>É hoje!</b> @else Viagem feita. @endif
        @else
          {{ $trip->people }} {{ $trip->people === 1 ? 'viajante' : 'viajantes' }}. Defina as datas para ver a contagem regressiva e os prazos das tarefas.
        @endif
      </p>
      <div class="lm-ctas lm-enter" style="{{ $in(.38) }}">
        <a class="btn" href="{{ route('quadro') }}">Abrir o quadro <svg class="i arrow"><use href="#i-arrow"/></svg></a>
        <a class="lm-link" href="{{ route('roteiro') }}">Ver o roteiro</a>
      </div>
    @else
      <span class="lm-kicker lm-enter" style="{{ $in(.05, 8) }}"><b>Oi</b>{{ auth()->user()->name }}, bem-vindo ao GoWorld</span>
      <h1 class="lm-headline">
        <span><span class="lm-enter" style="display:block;{{ $in(.1, 0) }};--lm-y:100%">Pra onde</span></span>
        <span><span class="lm-enter" style="display:block;{{ $in(.18, 0) }};--lm-y:100%">a gente vai?</span></span>
      </h1>
      <p class="lm-description lm-enter" style="{{ $in(.3) }}">Escolha o país, monte a lista de lugares, distribua no roteiro e junte o dinheiro no cofrinho. Tudo começa com uma viagem.</p>
      <div class="lm-ctas lm-enter" style="{{ $in(.38) }}">
        <button class="btn" type="button" data-trip-new>Nova viagem <svg class="i arrow"><use href="#i-arrow"/></svg></button>
      </div>
    @endif
  </div>

  {{-- Ilustração (adaptada do Brusha): colinas com ondas, o globo GoWorld na pedra, o sol que olha o cursor e o avião no lugar do pássaro --}}
  <div class="lm-illustration" aria-hidden="true">
    <svg viewBox="0 0 1424 457">
      <defs>
        @foreach ($hills as $i => [$d])<clipPath id="hill{{ $i }}"><path d="{{ $d }}"/></clipPath>@endforeach
      </defs>

      {{-- fundo: colinas azuis --}}
      <g class="lm-enter" style="{{ $in(.42, 40) }}">
        @foreach ($hills as [$d])<path d="{{ $d }}" fill="#9fc0f5"/>@endforeach
        <path d="M300 252 C 352 232, 400 220, 450 232 C 470 250, 446 280, 404 286 C 360 292, 316 280, 300 252 Z" fill="#c9dcfb"/>
        <path d="M1090 250 C 1140 232, 1210 236, 1250 250 C 1210 266, 1140 268, 1090 250 Z" fill="#c9dcfb"/>
        <path d="M1330 300 C 1334 252, 1372 222, 1424 218 L 2140 216 V 336 L 1330 336 Z" fill="#c9dcfb"/>
        <path d="M-720 457 L -720 392 C -560 380, -400 374, -260 384 C -200 362, -160 352, -110 352 C -40 350, 30 380, 70 457 Z" fill="#2f6b44"/>
      </g>

      {{-- ondas que correm dentro das colinas --}}
      <g class="lm-enter" style="{{ $in(.46, 40) }}">
        @foreach ($hills as $i => [$d, $x0, $x1, $y0, $y1])
          <g clip-path="url(#hill{{ $i }})" fill="none" stroke="#eaf2ff" stroke-width="2.4" stroke-linecap="round" opacity=".7">
            @for ($y = $y0 + 18, $r = 0; $y < $y1; $y += 30, $r++)
              <path class="drift @if($r % 2) rev @endif" style="--d:{{ 5 + ($r % 3) * 1.5 }}s" d="{{ $wave($x0 - 160 + ($r % 2) * 40, $y, (int) ceil(($x1 - $x0 + 320) / 80)) }}"/>
            @endfor
          </g>
        @endforeach
      </g>

      {{-- pinos de destino nas colinas e um barquinho nas ondas --}}
      <g class="lm-enter" style="{{ $in(.56, 24) }}">
        @foreach ([[436, 226, 0], [1010, 252, 1]] as [$x, $y, $k])
          <g transform="translate({{ $x }} {{ $y }})">
            <ellipse cy="16" rx="9" ry="3" fill="#131c45" opacity=".18"/>
            <g class="pin lm-touch" style="--dl:-{{ $k * .7 }}s"><path d="M0 -30 C-12 -30 -18 -21 -18 -13 C-18 0 0 14 0 14 C0 14 18 0 18 -13 C18 -21 12 -30 0 -30 Z" fill="#1644b0"/><circle cy="-14" r="6.5" fill="#ffd400"/></g>
          </g>
        @endforeach
        <g transform="translate(1236 264)"><g class="boat">
          <path d="M30 -50 L30 0" stroke="#131c45" stroke-width="2.4"/>
          <path d="M32 -48 L32 -5 L60 -5 Z" fill="#fff" stroke="#d6e1f4" stroke-width="1.5"/>
          <path d="M28 -40 L28 -5 L8 -5 Z" fill="#ffd400"/>
          <path d="M30 -50 L40 -46 L30 -42 Z" fill="#1644b0"/>
          <path d="M0 0 L62 0 L52 13 L10 13 Z" fill="#1644b0"/>
        </g></g>
      </g>

      {{-- sol amarelo e estrela à direita --}}
      <g class="lm-enter" style="{{ $in(.6, 18) }}">
        <g class="float" transform="translate(1144 56)"><path class="pop lm-touch" d="M33 2 L41.5 22.5 L63 24 L46.5 38.5 L52 61 L33 49 L13.5 61.5 L19.5 38.5 L3 24.5 L24.5 22 Z" fill="#ffd400" stroke="#ffd400" stroke-width="3" stroke-linejoin="round"/></g>
        <g transform="translate(1206 96)"><path class="pop lm-touch" d="M52 3 C 80 2, 102 24, 101 53 C 100 80, 78 102, 50 101 C 23 100, 2 78, 3 51 C 4 24, 25 4, 52 3 Z" fill="#ffd400"/></g>
      </g>

      {{-- céu de viagem: nuvens, balões e passarinhos espalhados pelo lado direito do topo --}}
      <g class="lm-enter" style="{{ $in(.66, 18) }}">
        {{-- perto do globo (aparecem em qualquer tela) --}}
        @foreach ([[1010, 6, .9, 0], [836, 70, .6, 2], [1300, 178, .75, 1]] as [$x, $y, $s, $k])
          <g transform="translate({{ $x }} {{ $y }}) scale({{ $s }})"><g class="cloud" style="--d:{{ 9 + $k * 3 }}s">
            <path d="M10 36 C0 36 0 22 12 20 C12 8 28 4 36 12 C42 0 64 0 68 14 C80 10 92 20 86 30 C90 36 84 36 80 36 Z" fill="#fff" stroke="#dfe8f7" stroke-width="2"/>
          </g></g>
        @endforeach

        {{-- canto superior direito (só em telas largas, onde sobra céu) --}}
        <g class="sky-extra">
          @foreach ([[1150, -236, 1.15, 3], [1430, -150, .8, 4], [1620, -60, .7, 5], [1290, -40, .65, 6]] as [$x, $y, $s, $k])
            <g transform="translate({{ $x }} {{ $y }}) scale({{ $s }})"><g class="cloud" style="--d:{{ 9 + $k * 2 }}s">
              <path d="M10 36 C0 36 0 22 12 20 C12 8 28 4 36 12 C42 0 64 0 68 14 C80 10 92 20 86 30 C90 36 84 36 80 36 Z" fill="#fff" stroke="#dfe8f7" stroke-width="2"/>
            </g></g>
          @endforeach
          @foreach ([[1236, -206], [1262, -192], [1250, -222], [1282, -214]] as $i => [$x, $y])
            <g transform="translate({{ $x }} {{ $y }})"><path class="bird" style="--dl:-{{ $i * .3 }}s" d="M0 0 q 6 -6 12 0 q 6 -6 12 0" fill="none" stroke="#131c45" stroke-width="2" stroke-linecap="round"/></g>
          @endforeach
          {{-- balão grande (X de baixo) --}}
          <g transform="translate(1518 -84) scale(1.25)"><g class="balloon lm-touch">
            <path d="M35 0 C58 0 70 18 70 36 C70 58 48 74 42 86 L28 86 C22 74 0 58 0 36 C0 18 12 0 35 0 Z" fill="#ffd400"/>
            <path d="M35 0 C24 10 20 30 22 50 C24 66 30 78 32 86 L38 86 C40 78 46 66 48 50 C50 30 46 10 35 0 Z" fill="#1644b0"/>
            <path d="M12 22 C24 26 46 26 58 22" fill="none" stroke="#fff" stroke-width="2" opacity=".6"/>
            <path d="M29 86 L30 98 M41 86 L40 98" stroke="#131c45" stroke-width="1.6"/>
            <rect x="27" y="97" width="16" height="12" rx="2.5" fill="#a0672e"/>
          </g></g>
          {{-- balão pequeno, ao contrário nas cores (X de cima à direita) --}}
          <g transform="translate(1570 -262) scale(.8)"><g class="balloon lm-touch" style="animation-duration:9s;animation-delay:-3s">
            <path d="M35 0 C58 0 70 18 70 36 C70 58 48 74 42 86 L28 86 C22 74 0 58 0 36 C0 18 12 0 35 0 Z" fill="#1644b0"/>
            <path d="M35 0 C24 10 20 30 22 50 C24 66 30 78 32 86 L38 86 C40 78 46 66 48 50 C50 30 46 10 35 0 Z" fill="#ffd400"/>
            <path d="M12 22 C24 26 46 26 58 22" fill="none" stroke="#fff" stroke-width="2" opacity=".6"/>
            <path d="M29 86 L30 98 M41 86 L40 98" stroke="#131c45" stroke-width="1.6"/>
            <rect x="27" y="97" width="16" height="12" rx="2.5" fill="#a0672e"/>
          </g></g>
        </g>
      </g>

      {{-- pedra do centro, arbustos --}}
      <g class="lm-enter" style="{{ $in(.48, 40) }}">
        <path d="M420 457 C 424 378, 470 302, 560 280 C 620 266, 720 264, 792 280 C 872 300, 914 372, 922 457 Z" fill="#eedfcd"/>
        <path d="M486 326 C 540 296, 630 282, 724 286 C 650 304, 566 318, 486 326 Z" fill="#f6ecde"/>
        <path d="M128 457 C 132 412, 176 372, 232 368 C 270 366, 296 384, 320 380 C 360 372, 420 368, 460 396 C 484 414, 490 440, 488 457 Z" fill="#2f6b44"/>
        <path d="M1290 457 C 1296 420, 1330 392, 1376 388 C 1400 386, 1416 390, 1424 394 L 2140 396 V457 Z" fill="#2f6b44"/>
        <path d="M1150 457 C 1168 418, 1218 400, 1268 406 C 1300 412, 1312 438, 1314 457 Z" fill="#28633c"/>
      </g>

      {{-- o globo GoWorld na pedra (no lugar da menina): flutua, inclina, tem brilhos e um avião em órbita --}}
      @php $orbit = 'M512 159 a165 46 0 1 0 330 0 a165 46 0 1 0 -330 0'; @endphp
      <g class="lm-enter" style="{{ $in(.7, 35, .97) }}">
        {{-- mala apoiada na pedra, ao lado do globo --}}
        <g transform="translate(468 266) rotate(-6)"><g class="pop lm-touch">
          <path d="M22 0 h20 a4 4 0 0 1 4 4 v8 h-6 v-6 h-16 v6 h-6 v-8 a4 4 0 0 1 4 -4 Z" fill="#131c45"/>
          <rect x="0" y="10" width="64" height="46" rx="9" fill="#ffd400" stroke="#e3ad00" stroke-width="2"/>
          <rect x="14" y="10" width="6" height="46" fill="#1644b0"/><rect x="44" y="10" width="6" height="46" fill="#1644b0"/>
          <circle cx="32" cy="30" r="8" fill="#fff"/><circle cx="32" cy="30" r="5" fill="#1644b0"/><path d="M27 30 h10 M32 25 v10" stroke="#ffd400" stroke-width="1.5"/>
          <rect x="24" y="42" width="16" height="8" rx="2" fill="#ff6b4a" transform="rotate(8 32 46)"/>
          <circle cx="12" cy="58" r="3.5" fill="#131c45"/><circle cx="52" cy="58" r="3.5" fill="#131c45"/>
        </g></g>

        <g transform="rotate(-12 677 159)">
          <path id="gwOrbit" d="{{ $orbit }}" fill="none" stroke="#1644b0" stroke-width="2.2" stroke-dasharray="6 8" opacity=".45"/>
          {{-- avião atrás do globo (some quando passa por trás) --}}
          <g><animateMotion dur="8s" repeatCount="indefinite" rotate="auto"><mpath href="#gwOrbit"/></animateMotion>
            <path transform="rotate(90) scale(1.5) translate(-12 -12)" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" fill="#1644b0"/></g>
        </g>

        <g class="globe-bob"><g class="globe-tilt"><g class="pop lm-touch">
          <image href="{{ asset('img/logo-globe.png') }}" x="552" y="34" width="250" height="250"/>
          <ellipse cx="625" cy="92" rx="36" ry="16" fill="#fff" opacity=".22" transform="rotate(-30 625 92)"/>
        </g></g></g>

        {{-- metade da frente da órbita e o avião passando na frente --}}
        <g transform="rotate(-12 677 159)">
          <path d="M512 159 a165 46 0 0 0 330 0" fill="none" stroke="#1644b0" stroke-width="2.2" stroke-dasharray="6 8" opacity=".6"/>
          <g><animateMotion dur="8s" repeatCount="indefinite" rotate="auto"><mpath href="#gwOrbit"/></animateMotion>
            <animate attributeName="opacity" dur="8s" repeatCount="indefinite" values="1;1;0;0;1" keyTimes="0;.47;.5;.97;1"/>
            <path transform="rotate(90) scale(1.5) translate(-12 -12)" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" fill="#1644b0"/></g>
        </g>

        @foreach ([[548, 52, 1], [826, 96, .8], [806, 250, .65], [570, 236, .55]] as $i => [$x, $y, $sc])
          <g transform="translate({{ $x }} {{ $y }}) scale({{ $sc }})"><path class="twinkle" style="--dl:-{{ $i * .6 }}s" d="M0 -12 C1.5 -3 3 -1.5 12 0 C3 1.5 1.5 3 0 12 C-1.5 3 -3 1.5 -12 0 C-3 -1.5 -1.5 -3 0 -12 Z" fill="#ffd400"/></g>
        @endforeach
      </g>

      {{-- avião com rastro (no lugar do pássaro) --}}
      <g class="lm-enter" style="{{ $in(.8, 18) }}">
        <path d="M982 156 C 1010 140, 1040 124, 1072 118 C 1098 114, 1108 124, 1088 132 C 1064 142, 1062 156, 1090 150 C 1120 144, 1112 164, 1092 168 C 1076 172, 1088 182, 1116 178 C 1148 174, 1176 176, 1180 190" fill="none" stroke="#1644b0" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="7 7" opacity=".75"/>
        <g class="float"><g transform="translate(900 40) rotate(-60 48 48) scale(4)"><path class="lm-touch" d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" fill="#1644b0"/></g></g>
      </g>

      {{-- folhas que balançam --}}
      <g class="lm-enter" style="{{ $in(.52, 40) }}">
        @foreach ($plants as $i => [$x, $y, $a, $len, $half, $fill])
          <g transform="translate({{ $x }} {{ $y }}) rotate({{ $a }})">
            <g class="sway lm-touch" style="--a:{{ 2 + $i % 3 }}deg;--d:{{ 1.6 + ($i % 5) * .35 }}s;--dl:-{{ ($i % 4) * .4 }}s">
              <path d="{{ $leaf($len, $half) }}" fill="{{ $fill }}"/>
              <path d="M0 -4 L0 {{ -$len * .9 }} M0 {{ -$len * .35 }} L {{ $half * .6 }} {{ -$len * .55 }} M0 {{ -$len * .35 }} L {{ -$half * .6 }} {{ -$len * .55 }}" stroke="#8fbb84" stroke-width="2" stroke-linecap="round" fill="none"/>
            </g>
          </g>
        @endforeach
      </g>

      {{-- margaridas --}}
      <g class="lm-enter" style="{{ $in(.62, 30) }}">
        @foreach ([[260, 252, 1], [766, 300, .85], [1078, 258, .9]] as $i => [$x, $y, $s])
          <g transform="translate({{ $x }} {{ $y }}) scale({{ $s }})">
            <g class="sway" style="--a:3deg;--d:{{ 2 + $i * .4 }}s">
              <path d="M107 70 C 104 120, 98 160, 94 210 M37 128 C 40 160, 46 186, 50 210" stroke="#2f6b44" stroke-width="4" stroke-linecap="round" fill="none"/>
              <path d="M100 150 C 116 130, 140 128, 150 134 C 138 150, 116 156, 100 150 Z" fill="#428458"/>
              {!! $daisy(107, 56, 6, 48, 20, 11) !!}{!! $daisy(37, 116, 5, 30, 13, 7) !!}
            </g>
          </g>
        @endforeach
      </g>

      {{-- o sol com olhos que seguem o cursor --}}
      <g class="lm-enter" style="{{ $in(.4, -260, 1, 1.3) }}">
        <svg x="-24" y="160" width="248" height="210" viewBox="0 0 232 196" overflow="visible">
          <g class="pop lm-touch">
            <g class="spin"><polygon points="{{ $sunPts }}" fill="#ffd400" stroke="#ffd400" stroke-width="4" stroke-linejoin="round"/></g>
            <circle cx="118" cy="96" r="58" fill="#ffd400"/>
            <path d="M78 70 C 90 50, 118 42, 140 48 C 116 54, 96 62, 78 70 Z" fill="#ffe873"/>
            <g id="sunEyes" fill="#131c45"><ellipse cx="102" cy="106" rx="6.5" ry="13"/><ellipse cx="132" cy="106" rx="6.5" ry="13"/></g>
          </g>
        </svg>
      </g>

      {{-- passaporte e bilhete no canto, inclinados --}}
      <g class="lm-enter" style="{{ $in(.74, 30) }}">
        <g transform="translate(46 318) rotate(-11)"><g class="pop lm-touch">
          <g transform="translate(70 26) rotate(14)">
            <rect width="104" height="46" rx="6" fill="#fff" stroke="#e2e8f3" stroke-width="2"/>
            <rect width="30" height="46" rx="6" fill="#ffd400"/>
            <path d="M30 4 v38" stroke="#e2e8f3" stroke-width="2" stroke-dasharray="3 3"/>
            <path d="M44 14 h44 M44 24 h30 M44 34 h38" stroke="#c6d2e8" stroke-width="3" stroke-linecap="round"/>
            <path d="M9 23 l12 0 m-4 -4 l4 4 l-4 4" fill="none" stroke="#131c45" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </g>
          <rect width="104" height="142" rx="10" fill="#1644b0"/>
          <rect x="6" y="6" width="92" height="130" rx="7" fill="none" stroke="#3d68c9" stroke-width="1.5"/>
          <circle cx="52" cy="58" r="22" fill="none" stroke="#ffd400" stroke-width="2.5"/>
          <path d="M30 58 h44 M52 36 v44 M36 46 q16 6 32 0 M36 70 q16 -6 32 0" fill="none" stroke="#ffd400" stroke-width="1.8"/>
          <ellipse cx="52" cy="58" rx="9" ry="22" fill="none" stroke="#ffd400" stroke-width="1.8"/>
          <text x="52" y="104" text-anchor="middle" font-family="Plus Jakarta Sans, Inter, sans-serif" font-size="10" font-weight="800" letter-spacing="2" fill="#ffd400">PASSAPORTE</text>
          <text x="52" y="120" text-anchor="middle" font-family="Plus Jakarta Sans, Inter, sans-serif" font-size="8" font-weight="700" letter-spacing="1.5" fill="#9fc0f5">GOWORLD</text>
        </g></g>
      </g>
    </svg>
  </div>
</section>

@endsection

@push('js')
<script>
// Os olhos do sol seguem o cursor (só mouse; parados com movimento reduzido)
(() => {
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) document.querySelector('.lm-illustration svg')?.pauseAnimations();
  const eyes = document.getElementById('sunEyes'), hero = eyes?.closest('section');
  if (!hero || matchMedia('(prefers-reduced-motion: reduce)').matches || !matchMedia('(hover: hover) and (pointer: fine)').matches) return;
  const clamp = v => Math.min(1, Math.max(-1, v));
  hero.addEventListener('pointermove', e => {
    const r = hero.getBoundingClientRect();
    const x = clamp(((e.clientX - r.left) / r.width) * 2 - 1), y = clamp(((e.clientY - r.top) / r.height) * 2 - 1);
    eyes.style.transform = `translate(${(x * 7).toFixed(2)}px, ${(y * 4).toFixed(2)}px)`;
  });
  hero.addEventListener('pointerleave', () => { eyes.style.transform = ''; });
})();
</script>
@endpush
