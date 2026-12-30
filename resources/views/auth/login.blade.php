@extends('layouts.guest')
@section('title', 'Entrar')
@section('card')
<form class="form" method="POST" action="{{ route('login') }}" novalidate>
  @csrf
  <h1>Bem-vindo de volta</h1>
  <p class="sub">Entre para continuar planejando suas viagens.</p>

  @if ($errors->any())
    <div class="error" role="alert">{{ $errors->first() }}</div>
  @endif

  <div class="field">
    <label for="username">Usuário</label>
    <input id="username" name="username" type="text" value="{{ old('username') }}" required maxlength="30"
           autocomplete="username" autocapitalize="none" spellcheck="false" autofocus placeholder="seu.usuario">
  </div>
  <div class="field pw">
    <label for="password">Senha</label>
    <div class="inp">
      <input id="password" name="password" type="password" required maxlength="200" autocomplete="current-password" placeholder="Sua senha">
      <button type="button" class="eye" data-eye="password" aria-label="Mostrar senha"><svg class="i"><use href="#i-eye"/></svg></button>
    </div>
  </div>
  <div class="cbx-46">
    <input type="checkbox" id="remember" name="remember" value="1" class="inp-cbx" @checked(old('remember'))>
    <label for="remember" class="cbx"><span><svg viewBox="0 0 12 10" height="10" width="12" aria-hidden="true"><polyline points="1.5 6 4.5 9 10.5 1"/></svg></span><span>Manter conectado neste aparelho</span></label>
  </div>
  <button class="go" type="submit">Entrar</button>
  <p class="alt">Novo por aqui? <a href="{{ route('register') }}">Criar uma conta</a></p>
</form>
@endsection
