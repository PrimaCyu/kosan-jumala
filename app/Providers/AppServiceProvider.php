<?php

namespace App\Providers;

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
        // Register Model Observers for Automated Real-Time Cache Invalidation
        \App\Models\ProductKosan::observe(\App\Observers\KosanObserver::class);
        \App\Models\ProductKamarKosan::observe(\App\Observers\KamarObserver::class);
        \App\Models\PriceKamar::observe(\App\Observers\KamarSubItemObserver::class);
        \App\Models\ProductKamarImageKosan::observe(\App\Observers\KamarSubItemObserver::class);
        \App\Models\FasilitasKamar::observe(\App\Observers\KamarSubItemObserver::class);
        \App\Models\ProductImageKosan::observe(\App\Observers\KamarSubItemObserver::class);
        \App\Models\Tamu::observe(\App\Observers\KamarSubItemObserver::class);
        \App\Models\Testimoni::observe(\App\Observers\TestimoniObserver::class);

        \Illuminate\Support\Facades\View::composer('*', function ($view) {
            try {
                $globalSosmed = once(function () {
                    return \Illuminate\Support\Facades\Cache::remember('global_sosial_media', 3600, function () {
                        if (\Illuminate\Support\Facades\Schema::hasTable('sosial_media')) {
                            return \App\Models\SosialMedia::all();
                        }
                        return collect();
                    });
                });
                $view->with('globalSosmed', $globalSosmed);
            } catch (\Throwable $e) {
                // Ignore if DB not ready
            }
        });

        \Illuminate\Support\Facades\View::composer('backend.dashboard.main', function ($view) {
            try {
                $pendingData = once(function () {
                    $user = auth()->user();
                    if (!$user) {
                        return ['count' => 0, 'items' => collect()];
                    }

                    return [
                        'count' => \App\Models\Tamu::where('status', 'pending')
                            ->whereNull('checked_out_at')
                            ->count(),
                        'items' => \App\Models\Tamu::with(['productKamarKosan.productKosan'])
                            ->where('status', 'pending')
                            ->whereNull('checked_out_at')
                            ->orderByDesc('created_at')
                            ->take(5)
                            ->get(),
                    ];
                });

                $view->with('pendingBookingCount', $pendingData['count']);
                $view->with('navbarPendingBookings', $pendingData['items']);
            } catch (\Throwable $e) {
                // Ignore during initial migrations
            }
        });
    }
}
