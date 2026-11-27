<?php

namespace App\Providers;

use App\Support\MockUsers;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MockUsers::class, fn () => new MockUsers());
    }

    public function boot(): void
    {
        // Liga <x-icon> ao componente anônimo de SVG embutido.
        Blade::component('components.icon', 'icon');

        // Deixa o usuário (fictício) da sessão disponível em toda view.
        View::composer('*', function ($view) {
            $view->with('currentUser', session('user'));
        });
    }
}
