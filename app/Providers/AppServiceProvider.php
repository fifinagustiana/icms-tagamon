<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Material;
use App\Models\MaterialMasuk;
use App\Models\MaterialKeluar;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.admin', function ($view) {
            $menipisMaterials = Material::whereColumn('stok', '<=', 'stok_minimum')
                ->orderBy('stok', 'asc')
                ->take(5)
                ->get();

            $totalNotif = $menipisMaterials->count();

            $view->with([
                'notifMenipis' => $menipisMaterials,
                'totalNotif'   => $totalNotif,
            ]);
        });
    }
}
