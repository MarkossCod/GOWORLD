{{-- Compartilhar viagem (só o dono) e Entrar com convite (todos) --}}
@php $isOwner = $currentTrip && auth()->user()->can('delete', $currentTrip); @endphp
@if ($isOwner)
  @php
    $members = $currentTrip->users()->orderByRaw("role = 'owner' desc")->orderBy('name')->get();
    $invites = $currentTrip->invites->reject->expired();
    $roleName = ['owner' => 'Dono', 'editor' => 'Pode editar', 'viewer' => 'Só vê'];
  @endphp
  <dialog id="shareD" class="wide" @if(session('share')) data-open @endif>
    <div class="dh">
      <span class="ic"><svg class="i"><use href="#i-users"/></svg></span>
      <div><h3>Compartilhar · {{ $currentTrip->title() }}</h3><p>Quem entra pelo convite vê e edita os mesmos cards, roteiro, tarefas e cofrinho.</p></div>
      <button class="x" type="button" data-close aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button>
    </div>
    <div class="db share">
      <section>
        <h4>Novo convite</h4>
        <form method="POST" action="{{ route('invites.store', $currentTrip) }}" class="inv-new">@csrf
          <label class="f">Quem entrar
            <select name="role"><option value="editor">Pode editar</option><option value="viewer">Só pode ver</option></select>
          </label>
          <label class="f">O link vale por
            <select name="days"><option value="1">1 dia</option><option value="7" selected>7 dias</option><option value="30">30 dias</option><option value="0">Sem prazo</option></select>
          </label>
          <button class="btn" type="submit"><svg class="i"><use href="#i-plus"/></svg>Criar convite</button>
        </form>
      </section>

      <section>
        <h4>Convites ativos <span class="hint">({{ $invites->count() }})</span></h4>
        @forelse ($invites as $inv)
          @php $link = route('invite.show', $inv->token); @endphp
          <div class="inv">
            <div class="inv-top">
              <code class="code" aria-label="Código do convite">{{ implode('-', str_split($inv->token, 4)) }}</code>
              <span class="tag">{{ $roleName[$inv->role] }}</span>
              <small>{{ $inv->expires_at ? 'vence '.$inv->expires_at->locale('pt_BR')->translatedFormat('d M, H:i') : 'sem prazo' }}</small>
              <form method="POST" action="{{ route('invites.revoke', $inv) }}" onsubmit="return confirm('Revogar este convite? O link deixa de funcionar.')">@csrf @method('DELETE')
                <button class="lnk danger" type="submit">Revogar</button>
              </form>
            </div>
            <div class="copy">
              <input type="text" value="{{ $link }}" readonly aria-label="Link do convite">
              <button class="btn ghost sm" type="button" data-copy="{{ $link }}"><svg class="i"><use href="#i-copy"/></svg><span>Copiar link</span></button>
              <button class="btn ghost sm" type="button" data-copy="{{ $inv->token }}"><span>Copiar código</span></button>
            </div>
          </div>
        @empty
          <p class="hint">Nenhum convite ativo. Crie um acima e mande o link para quem vai viajar com você.</p>
        @endforelse
      </section>

      <section>
        <h4>Participantes <span class="hint">({{ $members->count() }})</span></h4>
        <ul class="mem">
          @foreach ($members as $m)
            <li>
              <span class="av sm">{{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}</span>
              <div><b>{{ $m->name }}</b>@if($m->id === auth()->id()) <small>(você)</small>@endif<br><small>{{ '@'.$m->username }}</small></div>
              <span class="tag {{ $m->pivot->role }}">{{ $roleName[$m->pivot->role] }}</span>
              @if ($m->pivot->role !== 'owner')
                <form method="POST" action="{{ route('members.remove', [$currentTrip, $m]) }}" onsubmit="return confirm('Tirar {{ e($m->name) }} da viagem?')">@csrf @method('DELETE')
                  <button class="x" type="submit" aria-label="Tirar {{ $m->name }} da viagem" title="Tirar da viagem"><svg class="i"><use href="#i-trash"/></svg></button>
                </form>
              @endif
            </li>
          @endforeach
        </ul>
      </section>
    </div>
  </dialog>
@endif

<dialog id="joinD" @if(session('join')) data-open @endif>
  <form method="POST" action="{{ route('invite.find') }}">@csrf
    <div class="dh">
      <span class="ic"><svg class="i"><use href="#i-users"/></svg></span>
      <div><h3>Entrar com convite</h3><p>Cole o link que recebeu ou digite o código de 14 caracteres.</p></div>
      <button class="x" type="button" data-close aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button>
    </div>
    <div class="db">
      @if (session('err'))<p class="err" role="alert">{{ session('err') }}</p>@endif
      <label class="f">Link ou código<input name="codigo" required maxlength="300" autocomplete="off" placeholder="Ex.: ABCD-EFGH-JKMN-PQ"></label>
    </div>
    <div class="df"><span class="sp"></span><button class="btn ghost" type="button" data-close>Cancelar</button><button class="btn sun" type="submit">Continuar</button></div>
  </form>
</dialog>
