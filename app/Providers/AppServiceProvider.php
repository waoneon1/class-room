<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        View::composer('siswa.partials.notification_bell', function ($view) {
            $user = auth()->user();

            if ($user && $user->role === 'siswa') {
                $view->with([
                    'unreadNotifikasiCount' => $user->unreadNotifications()->count(),
                    'recentNotifikasi' => $user->notifications()->latest()->limit(8)->get(),
                ]);
            } else {
                $view->with([
                    'unreadNotifikasiCount' => 0,
                    'recentNotifikasi' => collect(),
                ]);
            }
        });
    }
}
