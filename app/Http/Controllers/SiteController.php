<?php

namespace App\Http\Controllers;

use App\Support\CnData;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('pages.home', ['pageTitle' => null]);
    }

    public function movies(): View
    {
        return view('pages.movies', ['pageTitle' => 'Em cartaz']);
    }

    public function movie(string $slug): View
    {
        $movie = CnData::movieBySlug($slug);

        return view('pages.movie', [
            'pageTitle' => $movie ? $movie['title'] : 'Filme não encontrado',
            'slug' => $slug,
        ]);
    }

    public function session(string $id): View
    {
        $session = CnData::sessionById((int) $id);
        $movie = $session ? CnData::movieById((int) $session['movieId']) : null;

        return view('pages.session', [
            'pageTitle' => $movie ? 'Poltronas — '.$movie['title'] : 'Sessão não encontrada',
            'sessionId' => (int) $id,
        ]);
    }

    public function myTickets(): View
    {
        return view('pages.my-tickets', ['pageTitle' => 'Meus ingressos']);
    }

    public function prices(): View
    {
        return view('pages.prices', ['pageTitle' => 'Preços']);
    }
}
