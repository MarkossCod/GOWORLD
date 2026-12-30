@extends('layouts.app')
@section('title', 'Buscar e reservar')
@push('css')<link rel="stylesheet" href="{{ asset('css/search.css') }}">@endpush
@use('App\Support\Links')

@section('content')
@if (! $trip)
  <div class="card empty">
    <img src="{{ asset('img/logo-globe.png') }}" alt="">
    <h2>Crie uma viagem primeiro</h2>
    <p>Os atalhos de busca já abrem cada site com a cidade, as datas e o número de pessoas.</p>
    <button class="btn" type="button" data-trip-new>Nova viagem</button>
  </div>
@else
@php
  $when = $trip->start_date ? $trip->start_date->locale('pt_BR')->translatedFormat('d M').($trip->end_date ? ' a '.$trip->end_date->locale('pt_BR')->translatedFormat('d M') : '') : 'sem data';
  $palette = ['#1644b0', '#ff6b4a', '#0fb5a2', '#7c5cff', '#ec4899', '#f5a524', '#0063d8'];
  $color = fn ($s) => $palette[abs(crc32((string) $s)) % count($palette)];
  $groups = [
      ['hotel', '#7c5cff', 'Hospedagem', ['airbnb', 'booking']],
      ['ticket', '#0fb5a2', 'Passeios', ['gyg', 'trip']],
      ['plane', '#f5a524', 'Voos e mapa', ['flights', 'maps']],
  ];
  $cards = array_merge([['', $trip->countryName(), 'País todo']], array_map(fn ($c, $n) => [$c, $c, $n.' '.($n === 1 ? 'card' : 'cards').' no quadro'], array_keys($cities), $cities));
@endphp

<div class="page-head">
  <div>
    <h1>Buscar e reservar · {{ $trip->title() }}</h1>
    <p>Atalhos que abrem cada site já com a cidade, as datas e o número de pessoas. Achou algo bom? Copie o link e cole no card do quadro.</p>
  </div>
  <a class="btn ghost" href="{{ route('quadro') }}"><svg class="i"><use href="#i-quadro"/></svg>Ir para o quadro</a>
</div>

<div class="cities">
  @foreach ($cards as $i => [$city, $label, $tag])
    @php $links = Links::for($trip, $city ?: null); $k = $color($label); @endphp
    <article class="cc2" style="--d:{{ $i * 60 }}ms">
      <div class="cover" style="--k:{{ $k }}">
        <svg viewBox="0 0 300 150" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
          <rect width="300" height="150" fill="{{ $k }}"/><circle cx="250" cy="30" r="70" fill="#fff" opacity=".18"/><circle cx="40" cy="160" r="80" fill="#fff" opacity=".12"/>
          <path d="M0 120 Q60 95 120 112 T240 104 T300 110 V150 H0z" fill="#000" opacity=".18"/>
          <path d="M20 90C80 70 120 90 180 62" fill="none" stroke="#fff" stroke-width="2" stroke-dasharray="6 6" opacity=".7"/>
          <g transform="translate(186 44) rotate(30) scale(1.1)"><path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" fill="#fff" opacity=".9"/></g>
        </svg>
        <span class="k">{{ $tag }}</span>
        <h3>{{ $label }}</h3>
        <div class="meta"><span><svg class="i"><use href="#i-cal"/></svg>{{ $when }}</span><span><svg class="i"><use href="#i-target"/></svg>{{ $trip->people }} {{ $trip->people === 1 ? 'pessoa' : 'pessoas' }}</span></div>
      </div>
      <div class="bd">
        @foreach ($groups as [$icon, $c, $title, $keys])
          <div class="grp">
            <b><span style="--c:{{ $c }}"><svg class="i"><use href="#i-{{ $icon }}"/></svg></span>{{ $title }}</b>
            <div class="lk">
              @foreach ($keys as $key)
                <a href="{{ $links[$key][1] }}" target="_blank" rel="noopener noreferrer nofollow">{{ $links[$key][0] }}<svg class="i"><use href="#i-out"/></svg></a>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    </article>
  @endforeach
</div>
@if (! $cities)
  <p class="hint tip-cities">Coloque a cidade nos cards do quadro para ganhar atalhos por cidade.</p>
@endif
@endif
@endsection
