<?php

namespace App\Providers;

use App\Crud\GeneradorCrud;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GeneradorCrud::class, fn ($app) => new GeneradorCrud(
            $app->make(Filesystem::class),
            config('crud'),
            base_path(),
        ));
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
