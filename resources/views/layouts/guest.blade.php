<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="referrer" content="no-referrer">
<title>@yield('title') · GoWorld</title>
<link rel="icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
@include('partials.icons')
<main class="auth">
  {{-- Fundo: cores da marca desfocadas atrás do vidro --}}
  <div class="blur" aria-hidden="true">
    <span style="left:4%;top:16%;width:30%;height:34%;background:#1644b0"></span>
    <span style="right:6%;top:12%;width:26%;height:30%;background:#ffd400;animation-delay:-4s"></span>
    <span style="left:30%;top:58%;width:20%;height:30%;background:#0063d8;animation-delay:-7s"></span>
    <span style="right:16%;bottom:6%;width:18%;height:22%;background:#f5a524;animation-delay:-2s"></span>
  </div>

  <div class="glass">
    <aside class="brandside">
      <div class="logo"><img src="{{ asset('img/logo-globe.png') }}" alt="GoWorld"></div>
      <div>
        <span class="brandname">GoWorld</span>
        <h2>Planeje a viagem inteira, do sonho ao embarque.</h2>
        <p>Escolha o destino, organize os lugares e acompanhe cada passo até a ida.</p>
      </div>
      <ul class="perks">
        <li><span><svg class="i"><use href="#i-quadro"/></svg></span>Quadro de lugares por prioridade</li>
        <li><span><svg class="i"><use href="#i-roteiro"/></svg></span>Roteiro dia a dia</li>
        <li><span><svg class="i"><use href="#i-cofrinho"/></svg></span>Cofrinho com meta e reserva</li>
      </ul>
      <small>Seus dados ficam só na sua conta.</small>
    </aside>
    @yield('card')
  </div>
</main>
<div class="leave-veil" aria-hidden="true"></div>
<script>
// Mostrar / esconder senha
document.querySelectorAll('[data-eye]').forEach(b => b.addEventListener('click', () => {
  const i = document.getElementById(b.dataset.eye), show = i.type === 'password';
  i.type = show ? 'text' : 'password';
  b.setAttribute('aria-label', show ? 'Esconder senha' : 'Mostrar senha');
  b.querySelector('use').setAttribute('href', show ? '#i-eyeoff' : '#i-eye');
}));

// Entrar / Criar conta: transição suave antes de enviar (a abertura da logo continua na próxima página)
document.querySelectorAll('form.form').forEach(f => f.addEventListener('submit', e => {
  if (f.dataset.sent) return;            // segundo envio passa direto
  e.preventDefault();
  f.dataset.sent = '1';
  f.querySelector('.go')?.setAttribute('disabled', '');
  document.body.classList.add('leaving');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  setTimeout(() => HTMLFormElement.prototype.submit.call(f), reduce ? 0 : 520);
}));
// Voltar pelo navegador não deve mostrar a tela já esmaecida
addEventListener('pageshow', e => { if (e.persisted) { document.body.classList.remove('leaving'); document.querySelectorAll('form.form').forEach(f => { delete f.dataset.sent; f.querySelector('.go')?.removeAttribute('disabled'); }); } });
</script>
@stack('js')
</body>
</html>
