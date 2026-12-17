<?php

namespace App\Providers;

use App\Services\Chatbot\InterpreteIntencion;
use App\Services\Chatbot\InterpreteIntencionReglas;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(InterpreteIntencion::class, InterpreteIntencionReglas::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        DB::prohibitDestructiveCommands(true);
    }
}
