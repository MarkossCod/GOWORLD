<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Buscar e reservar: atalhos por cidade (deep links), sem consultar os sites. */
class SearchController extends Controller
{
    public function index(Request $request)
    {
        $trip = $request->user()->currentTrip()?->load('items');
        $cities = [];
        if ($trip) {
            // primeiro as cidades na ordem da rota, depois as que ainda não têm dia
            $ordered = collect($trip->route())->merge($trip->items->pluck('city'))->filter()->unique()->values();
            foreach ($ordered as $c) {
                $cities[$c] = $trip->items->where('city', $c)->count();
            }
        }

        return view('search', ['trip' => $trip, 'cities' => $cities]);
    }
}
