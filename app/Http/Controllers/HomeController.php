<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Início: só a capa ilustrada com a viagem atual. */
    public function __invoke(Request $request)
    {
        return view('home', ['trip' => $request->user()->currentTrip()]);
    }
}
