{{-- Novo card / Editar card. O JS troca título, ação e valores. --}}
@use('App\Models\Item')
@php
  $reopenItem = $errors->any() && old('_form') === 'item';
  $cities = $trip->items->pluck('city')->filter()->unique()->sort()->values();
@endphp
<dialog id="itemD" class="wide"
        data-store="{{ route('items.store', $trip) }}" data-update="{{ url('itens') }}"
        data-country="{{ $trip->countryName() }}" data-people="{{ $trip->people }}"
        data-start="{{ $trip->start_date?->toDateString() }}" data-end="{{ $trip->end_date?->toDateString() }}"
        @if($reopenItem) data-reopen="{{ old('_item') }}" @endif>
  <form method="POST" id="itemF" action="{{ route('items.store', $trip) }}">
    @csrf
    <input type="hidden" name="_method" value="POST" id="iMethod">
    <input type="hidden" name="_form" value="item">
    <input type="hidden" name="_item" id="iId" value="{{ old('_item') }}">

    <div class="dh">
      <span class="ic"><svg class="i"><use href="#i-cards"/></svg></span>
      <div><h3 id="iTitle">Novo card</h3><p>Lugar, passeio, hotel… tudo que pode entrar na viagem.</p></div>
      <button class="x" type="button" data-close aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button>
    </div>

    <div class="db">
      @if ($reopenItem)<p class="err" role="alert">{{ $errors->first() }}</p>@endif

      <fieldset class="sec"><legend><span class="n">1</span>O básico</legend>
        <label class="f w">Nome<input name="name" required maxlength="120" value="{{ old('name') }}" placeholder="Ex.: Museu do Louvre"></label>
        <label class="f">Tipo
          <select name="kind">@foreach (Item::KINDS as $k => [$label])<option value="{{ $k }}" @selected(old('kind', 'place') === $k)>{{ $label }}</option>@endforeach</select>
        </label>
        <label class="f">Prioridade (coluna)
          <select name="tier">@foreach (Item::TIERS as $t => [$label])<option value="{{ $t }}" @selected(old('tier', '') === $t)>{{ $label }}</option>@endforeach</select>
        </label>
      </fieldset>

      <fieldset class="sec"><legend><span class="n">2</span>Onde e quando</legend>
        <label class="f">Cidade<input name="city" maxlength="60" list="cityList" value="{{ old('city') }}" placeholder="Ex.: Paris" autocomplete="off"></label>
        <datalist id="cityList">@foreach ($cities as $c)<option value="{{ $c }}">@endforeach</datalist>
        <label class="f">Dia do roteiro
          <select name="day">
            <option value="">Sem dia</option>
            @foreach ($trip->days() as $n => $d)
              <option value="{{ $n }}" @selected((string) old('day') === (string) $n)>Dia {{ $n }}{{ $d ? ' · '.$d->locale('pt_BR')->translatedFormat('D d/m') : '' }}</option>
            @endforeach
          </select>
        </label>
        <label class="f">Início<input type="time" name="time" value="{{ old('time') }}"></label>
        <label class="f">Término<input type="time" name="end_time" value="{{ old('end_time') }}"><small>Só vale se for depois do início.</small></label>
      </fieldset>

      <fieldset class="sec"><legend><span class="n">3</span>Custos</legend>
        <label class="f">Valor total<input type="number" name="cost" min="0" step="0.01" inputmode="decimal" value="{{ old('cost') }}" placeholder="0,00"></label>
        <label class="f">Moeda
          <select name="cur">
            <option value="BRL" @selected(old('cur', 'BRL') === 'BRL')>Real (R$)</option>
            @if ($trip->cur_code !== 'BRL')<option value="LOCAL" @selected(old('cur') === 'LOCAL')>Moeda local ({{ $trip->cur_code }})</option>@endif
          </select>
        </label>
        <label class="tgl w"><input type="checkbox" name="ok" value="1" @checked(old('ok'))><span></span>Já reservado ou pago</label>
        <p class="note f w" id="iConv" hidden></p>
      </fieldset>

      <fieldset class="sec"><legend><span class="n">4</span>Links e notas</legend>
        <label class="f w">Saiba mais (site oficial, avaliação…)<input type="url" name="link" maxlength="2000" value="{{ old('link') }}" placeholder="https://"></label>
        <label class="f w">Link de compra ou reserva<input type="url" name="buy" maxlength="2000" value="{{ old('buy') }}" placeholder="https://"><small>Só links https. Links inseguros são descartados ao salvar.</small></label>
        <label class="tgl w"><input type="checkbox" name="onsite" value="1" @checked(old('onsite'))><span></span>Compra feita no local (sem compra online)</label>
        <label class="f w">Notas<textarea name="notes" rows="3" maxlength="2000" placeholder="Horários, dicas, quem indicou…">{{ old('notes') }}</textarea></label>
        <div class="f w"><span>Atalhos de busca</span><div class="quick" id="iQuick"></div></div>
      </fieldset>
    </div>

    <div class="df">
      <button class="btn danger" type="submit" form="itemDel" id="iDel" hidden><svg class="i"><use href="#i-trash"/></svg>Excluir</button>
      <span class="sp"></span>
      <button class="btn ghost" type="button" data-close>Cancelar</button>
      <button class="btn sun" type="submit">Salvar card</button>
    </div>
  </form>
</dialog>
<form method="POST" id="itemDel" hidden onsubmit="return confirm('Excluir este card? Ele sai do quadro e do roteiro.')">@csrf @method('DELETE')</form>
<script>window.GW_TRIP = {{ Illuminate\Support\Js::from(['cur' => $trip->cur_code, 'rate' => $trip->rate]) }};</script>
