@extends('layouts.app')
@section('title', 'Convite')

@section('content')
<div class="invite-page">
  @if (! $invite)
    <div class="card empty">
      <img src="{{ asset('img/logo-globe.png') }}" alt="">
      <h2>Convite indisponível</h2>
      <p>Esse convite não existe, já venceu ou foi revogado pelo dono da viagem. Peça um link novo.</p>
      <a class="btn ghost" href="{{ route('home') }}">Voltar ao início</a>
    </div>
  @else
    @php
      $t = $invite->trip;
      $fmt = fn ($d) => $d?->locale('pt_BR')->translatedFormat('d M Y');
      $owner = $t->users()->wherePivot('role', 'owner')->first();
    @endphp
    <div class="card inv-card">
      <span class="flag">{{ $t->country }}</span>
      <p class="kicker">Convite para a viagem</p>
      <h1>{{ $t->title() }}</h1>
      <p class="hint">{{ $owner ? $owner->name.' convidou você.' : 'Você recebeu um convite.' }}</p>
      <dl class="inv-sum">
        <div><dt>País</dt><dd>{{ $t->countryName() }}</dd></div>
        <div><dt>Datas</dt><dd>{{ $t->start_date ? $fmt($t->start_date).($t->end_date ? ' a '.$fmt($t->end_date) : '') : 'A definir' }}</dd></div>
        <div><dt>Viajantes</dt><dd>{{ $t->people }} {{ $t->people === 1 ? 'pessoa' : 'pessoas' }}</dd></div>
        <div><dt>Você vai poder</dt><dd>{{ $invite->role === 'viewer' ? 'Só ver' : 'Ver e editar' }}</dd></div>
      </dl>
      @if ($member)
        <p class="hint">Você já participa desta viagem.</p>
        <form method="POST" action="{{ route('invite.accept', $invite->token) }}">@csrf<button class="btn">Abrir a viagem</button></form>
      @else
        <form method="POST" action="{{ route('invite.accept', $invite->token) }}" class="acts">@csrf
          <a class="btn ghost" href="{{ route('home') }}">Agora não</a>
          <button class="btn sun"><svg class="i"><use href="#i-users"/></svg>Entrar na viagem</button>
        </form>
      @endif
      @if ($invite->expires_at)<p class="hint small">Este convite vale até {{ $invite->expires_at->locale('pt_BR')->translatedFormat('d M, H:i') }}.</p>@endif
    </div>
  @endif
</div>
@endsection
