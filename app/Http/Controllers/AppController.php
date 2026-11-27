<?php

namespace App\Http\Controllers;

use App\Support\CnData;
use Illuminate\View\View;

class AppController extends Controller
{
    public function dashboard(): View
    {
        return view('pages.app.dashboard', ['pageTitle' => 'Visão geral']);
    }

    public function movies(): View
    {
        return view('pages.app.movies', ['pageTitle' => 'Filmes']);
    }

    public function sessions(): View
    {
        return view('pages.app.sessions', ['pageTitle' => 'Sessões']);
    }

    public function sessionEditor(string $id): View
    {
        $session = CnData::sessionById((int) $id);
        $movie = $session ? CnData::movieById((int) $session['movieId']) : null;

        return view('pages.app.session-editor', [
            'pageTitle' => $movie ? 'Sessão — '.$movie['title'] : 'Editor de sessão',
            'sessionId' => (int) $id,
        ]);
    }

    public function rooms(): View
    {
        return view('pages.app.rooms', ['pageTitle' => 'Salas']);
    }

    public function sales(): View
    {
        return view('pages.app.sales', ['pageTitle' => 'Vendas']);
    }

    public function settings(): View
    {
        return view('pages.app.settings', ['pageTitle' => 'Configurações']);
    }
}
