<?php

namespace App\Providers;

use App\Support\Countries;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Topo do layout: viagem atual, lista de viagens e países.
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with([
                'currentTrip' => $user?->currentTrip(),
                'allTrips' => $user?->trips ?? collect(),
                'countries' => Countries::sorted(),
                'currencies' => array_map(fn ($c) => $c[1], Countries::ALL),
            ]);
        });
    }
}
