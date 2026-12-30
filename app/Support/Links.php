<?php

namespace App\Support;

use App\Models\Trip;

/** Links de busca prontos (deep links). O sistema não consulta esses sites. */
final class Links
{
    public static function for(Trip $trip, ?string $city = null): array
    {
        $country = $trip->countryName();
        $q = $city ? "$city, $country" : $country;
        $p = max(1, $trip->people);
        $in = $trip->start_date?->toDateString();
        $out = $trip->end_date?->toDateString();
        $dates = fn (string $a, string $b) => ($in ? "&$a=$in" : '').($out ? "&$b=$out" : '');

        return [
            'airbnb' => ['Airbnb', 'https://www.airbnb.com.br/s/'.rawurlencode($q)."/homes?adults=$p".$dates('checkin', 'checkout')],
            'booking' => ['Booking', 'https://www.booking.com/searchresults.pt-br.html?ss='.rawurlencode($q)."&group_adults=$p&no_rooms=1".$dates('checkin', 'checkout')],
            'flights' => ['Google Flights', 'https://www.google.com/travel/flights?q='.rawurlencode("voos para $q".($in ? " em $in" : '').($out ? " volta $out" : ''))],
            'maps' => ['Google Maps', 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($q)],
            'gyg' => ['GetYourGuide', 'https://www.getyourguide.com.br/s/?q='.rawurlencode($q)],
            'trip' => ['Tripadvisor', 'https://www.tripadvisor.com.br/Search?q='.rawurlencode($q)],
        ];
    }

    /** "Ver preços" de uma hospedagem real: Booking procurando pelo nome e Airbnb na mesma região, com datas e pessoas. */
    public static function stay(string $name, string $city, string $country, int $people, ?string $in, ?string $out): array
    {
        $p = max(1, $people);
        $dates = fn (string $a, string $b) => ($in ? "&$a=$in" : '').($out ? "&$b=$out" : '');
        $where = implode(', ', array_filter([$city, $country]));

        return [
            'booking' => ['Booking', 'https://www.booking.com/searchresults.pt-br.html?ss='.rawurlencode("$name, $where")."&group_adults=$p&no_rooms=1".$dates('checkin', 'checkout')],
            'airbnb' => ['Airbnb', 'https://www.airbnb.com.br/s/'.rawurlencode($where)."/homes?adults=$p".$dates('checkin', 'checkout')],
        ];
    }

    public static function howTo(Trip $trip, string $from, string $to): string
    {
        $c = $trip->countryName();

        return 'https://www.rome2rio.com/map/'.rawurlencode("$from, $c").'/'.rawurlencode("$to, $c");
    }
}
