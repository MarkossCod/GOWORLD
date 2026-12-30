{{-- Nova viagem / Editar viagem (o JS troca título, ação e valores) --}}
@php $reopen = $errors->any() && old('_form') === 'trip'; @endphp
<dialog id="tripD" data-currencies="{{ json_encode($currencies) }}" @if($reopen) data-reopen="{{ old('_trip') }}" @endif>
  <form method="POST" id="tripF" action="{{ route('trips.store') }}" data-store="{{ route('trips.store') }}" data-update="{{ url('viagens') }}">
    @csrf
    <input type="hidden" name="_method" value="POST" id="tMethod">
    <input type="hidden" name="_form" value="trip">
    <input type="hidden" name="_trip" id="tId" value="{{ old('_trip') }}">

    <div class="dh">
      <span class="ic"><svg class="i"><use href="#i-plane"/></svg></span>
      <div><h3 id="tTitle">Nova viagem</h3><p>Preencha o destino, as datas e como vão juntar o dinheiro.</p></div>
      <button class="x" type="button" data-close aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button>
    </div>

    <div class="db">
      @if ($reopen)
        <p class="err" role="alert">{{ $errors->first() }}</p>
      @endif

      <fieldset class="sec"><legend><span class="n">1</span>Destino</legend>
        <label class="f">País
          <select name="country" id="tCountry" required>
            @foreach ($countries as $code => $name)
              <option value="{{ $code }}" @selected(old('country', 'FR') === $code)>{{ $name }}</option>
            @endforeach
          </select>
        </label>
        <label class="f">Nome da viagem
          <input name="name" id="tName" maxlength="80" value="{{ old('name') }}" placeholder="Ex.: Lua de mel na Itália">
          <small>Opcional. Sem nome, usamos o país.</small>
        </label>
      </fieldset>

      <fieldset class="sec"><legend><span class="n">2</span>Datas e viajantes</legend>
        <label class="f">Ida<input type="date" name="start_date" id="tStart" value="{{ old('start_date') }}"></label>
        <label class="f">Volta<input type="date" name="end_date" id="tEnd" value="{{ old('end_date') }}"></label>
        <label class="f">Viajantes<input type="number" name="people" id="tPeople" min="1" max="50" required value="{{ old('people', 2) }}"></label>
        <div class="f"><span>&nbsp;</span><div class="note" id="tNights">Escolha as datas para ver as noites</div></div>
      </fieldset>

      <fieldset class="sec"><legend><span class="n">3</span>Dinheiro</legend>
        <label class="f">Moeda local<input id="tCur" readonly tabindex="-1" value="EUR"></label>
        <label class="f">Câmbio: R$ por 1 unidade<input type="number" name="rate" id="tRate" step="0.0001" min="0" value="{{ old('rate') }}" placeholder="6.20" inputmode="decimal"></label>
        <label class="f">Reserva para imprevistos (%)<input type="number" name="reserve" id="tReserve" step="0.5" min="0" max="100" required value="{{ old('reserve', 10) }}"></label>
        <label class="f">Meta fixa em R$<input type="number" name="goal" id="tGoal" step="0.01" min="0" value="{{ old('goal') }}" placeholder="Vazio = calcular sozinho" inputmode="decimal"></label>
        <div class="note f w" id="tRateNote">Sem câmbio, os custos em EUR não entram na meta. Informe quantos reais vale 1 EUR.</div>
      </fieldset>
    </div>

    <div class="df">
      <button class="btn danger" type="submit" form="tripDel" id="tDel" hidden>Excluir viagem</button>
      <span class="sp"></span>
      <button class="btn ghost" type="button" data-close>Cancelar</button>
      <button class="btn sun" type="submit">Salvar viagem</button>
    </div>
  </form>
</dialog>
<form method="POST" id="tripDel" hidden>@csrf @method('DELETE')</form>
