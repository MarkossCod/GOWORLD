{{-- Um card do quadro. $it = Item, $trip = Trip --}}
@php
  [$kindLabel, $kindColor] = \App\Models\Item::KINDS[$it->kind] ?? \App\Models\Item::KINDS['other'];
  $brlV = $it->costBrl($trip->rate);
  $date = $it->day ? ($trip->days()[$it->day] ?? null) : null;
  $hhmm = fn ($t) => $t ? substr($t, 0, 5) : null;
  $edit = [
      'id' => $it->id, 'name' => $it->name, 'kind' => $it->kind, 'tier' => $it->tier, 'city' => $it->city,
      'day' => $it->day, 'time' => $hhmm($it->time), 'end_time' => $hhmm($it->end_time), 'cost' => $it->cost,
      'cur' => $it->cur, 'ok' => $it->ok, 'link' => $it->link, 'buy' => $it->buy, 'onsite' => $it->onsite, 'notes' => $it->notes,
  ];
@endphp
<article class="kcard" tabindex="0" data-brl="{{ round($brlV, 2) }}" draggable="{{ $canEdit ? 'true' : 'false' }}"
         data-id="{{ $it->id }}" data-kind="{{ $it->kind }}"
         data-search="{{ mb_strtolower($it->name.' '.$it->city.' '.$it->notes) }}"
         data-item="{{ json_encode($edit) }}" aria-label="{{ $it->name }}">
  <div class="kc-top">
    <span class="kind" style="--k:{{ $kindColor }}">{{ $kindLabel }}</span>
    @if ($it->ok)<span class="pill ok">● Reservado</span>@elseif($it->onsite)<span class="pill site">● Compra no local</span>@endif
    @if ($canEdit)<span class="grip" aria-hidden="true">⠿</span>@endif
  </div>
  <h4>{{ $it->name }}</h4>
  @if ($it->notes)<p class="kc-notes">{{ $it->notes }}</p>@endif
  <div class="kc-meta">
    @if ($it->city)<span><svg class="i"><use href="#i-pin"/></svg>{{ $it->city }}</span>@endif
    @if ($it->day)<span><svg class="i"><use href="#i-cal"/></svg>Dia {{ $it->day }}{{ $date ? ' · '.$date->locale('pt_BR')->translatedFormat('d/m') : '' }}{{ $it->time ? ' · '.$hhmm($it->time) : '' }}{{ $it->end_time ? '–'.$hhmm($it->end_time) : '' }}</span>@endif
  </div>
  @if ($it->cost || $it->link || $it->buy)
    <div class="kc-foot">
      @if ($it->cost)
        <span class="cost">R$ {{ number_format($brlV, 0, ',', '.') }}@if($it->cur === 'LOCAL')<small>{{ $trip->cur_code }} {{ number_format($it->cost, 0, ',', '.') }}{{ $trip->rate ? '' : ' · sem câmbio' }}</small>@endif</span>
      @endif
      <span class="kc-links">
        @if ($it->link)<a href="{{ $it->link }}" target="_blank" rel="noopener noreferrer nofollow">Saiba mais<svg class="i"><use href="#i-out"/></svg></a>@endif
        @if ($it->buy)<a href="{{ $it->buy }}" target="_blank" rel="noopener noreferrer nofollow">Comprar<svg class="i"><use href="#i-out"/></svg></a>@endif
      </span>
    </div>
  @endif
  @if ($canEdit)
    <label class="kc-move">Mover para
      <select data-native data-move>
        @foreach (\App\Models\Item::TIERS as $t => [$label])
          <option value="{{ $t }}" @selected($it->tier === $t)>{{ $label }}</option>
        @endforeach
      </select>
    </label>
  @endif
</article>
