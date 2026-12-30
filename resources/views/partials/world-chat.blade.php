{{-- Chat do World: formulário em passos, a IA escolhida responde com sugestões que viram cards em Ideias. --}}
@use('App\Models\Item')
@use('App\Services\SuggestionService')
@php
  $cities = collect($trip->route())->merge($trip->items->pluck('city'))->filter()->unique()->take(6)->implode(', ');
@endphp
<dialog id="worldD" class="world" aria-labelledby="worldT">
  <header class="wh">
    <span class="orb sm" data-orb></span>
    <div><h3 id="worldT">World</h3><p id="worldSub">Seu assistente de viagem</p></div>
    <button class="btn ghost sm" type="button" id="worldRestart" title="Começar de novo"><svg class="i"><use href="#i-edit"/></svg><span>Recomeçar</span></button>
    <button class="x" type="button" data-close aria-label="Fechar"><svg class="i"><use href="#i-x"/></svg></button>
  </header>
  <div class="wlog" id="wlog" aria-live="polite"></div>
  <div class="wcomp" id="wcomp"></div>
</dialog>
<script>
  window.GW_WORLD = {{ Illuminate\Support\Js::from([
      'suggest' => route('trips.suggest', $trip),
      'save' => route('trips.suggest.save', $trip),
      'providers' => ['world' => (bool) config('services.opentripmap.key')] + SuggestionService::available(),
      'kinds' => Item::KINDS,
      'country' => $trip->countryName(),
      'people' => $trip->people,
      'cities' => $cities,
  ]) }};
</script>
