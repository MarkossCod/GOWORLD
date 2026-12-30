@extends('layouts.guest')
@section('title', 'Criar conta')
@section('card')
<form class="form" method="POST" action="{{ route('register') }}" novalidate>
  @csrf
  <h1>Criar conta</h1>
  <p class="sub">Você começa sem viagens e monta do seu jeito.</p>

  @if ($errors->any())
    <div class="error" role="alert">{{ $errors->first() }}</div>
  @endif

  <div class="cols">
    <div class="field">
      <label for="name">Seu nome</label>
      <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="60" autocomplete="name" autofocus placeholder="Como quer ser chamado">
    </div>
    <div class="field">
      <label for="username">Usuário</label>
      <input id="username" name="username" type="text" value="{{ old('username') }}" required minlength="3" maxlength="30"
             pattern="[a-z0-9._]+" autocomplete="username" autocapitalize="none" spellcheck="false" placeholder="seu.usuario" aria-describedby="userHelp">
      <small class="help" id="userHelp">Minúsculas, números, ponto ou _</small>
    </div>
    <div class="field pw">
      <label for="password">Senha</label>
      <div class="inp">
        <input id="password" name="password" type="password" required minlength="8" maxlength="200" autocomplete="new-password" placeholder="Crie uma senha">
        <button type="button" class="eye" data-eye="password" aria-label="Mostrar senha"><svg class="i"><use href="#i-eye"/></svg></button>
      </div>
    </div>
    <div class="field pw">
      <label for="password_confirmation">Repita a senha</label>
      <div class="inp">
        <input id="password_confirmation" name="password_confirmation" type="password" required maxlength="200" autocomplete="new-password" placeholder="Digite a mesma senha">
        <button type="button" class="eye" data-eye="password_confirmation" aria-label="Mostrar senha"><svg class="i"><use href="#i-eye"/></svg></button>
      </div>
    </div>
  </div>

  <div class="pwbox">
    <div class="pwhead"><span>Força da senha</span><div class="pwmeter" id="pwMeter" data-s="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div><b id="pwLabel" aria-live="polite">—</b></div>
    <ul class="reqs" id="pwReqs">
      <li data-r="len">8 caracteres</li>
      <li data-r="letter">Uma letra</li>
      <li data-r="number">Um número</li>
      <li data-r="extra">Maiúscula ou símbolo</li>
    </ul>
    <small class="match" id="pwMatch" aria-live="polite"></small>
  </div>

  <button class="go" type="submit">Criar conta</button>
  <p class="alt">Já tem conta? <a href="{{ route('login') }}">Entrar</a></p>
</form>
@endsection

@push('js')
<script>
// Força da senha e requisitos ao vivo (a validação de verdade continua no servidor)
(() => {
  const pw = document.getElementById('password'), conf = document.getElementById('password_confirmation');
  const meter = document.getElementById('pwMeter'), label = document.getElementById('pwLabel'), match = document.getElementById('pwMatch');
  const tests = { len: v => v.length >= 8, letter: v => /[a-zA-Z\u00C0-\u00FF]/.test(v), number: v => /\d/.test(v), extra: v => /[A-Z]/.test(v) && /[a-z]/.test(v) || /[^\w\s]/.test(v) };
  const names = ['—', 'Fraca', 'Razoável', 'Boa', 'Forte'];
  function check() {
    const v = pw.value;
    let s = 0;
    for (const [k, t] of Object.entries(tests)) {
      const ok = t(v);
      document.querySelector(`#pwReqs [data-r="${k}"]`).classList.toggle('ok', ok);
      s += ok;
    }
    if (v.length >= 12 && s >= 3) s = 4;
    meter.dataset.s = v ? Math.max(1, s) : 0;
    label.textContent = v ? names[Math.max(1, s)] : '—';
    match.textContent = conf.value ? (conf.value === v ? 'As senhas conferem.' : 'As senhas não são iguais.') : 'Repita a senha para confirmar.';
    match.className = 'match ' + (conf.value ? (conf.value === v ? 'ok' : 'bad') : '');
  }
  pw.addEventListener('input', check); conf.addEventListener('input', check); check();
})();
</script>
@endpush
