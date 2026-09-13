<?php

namespace App\Providers;

use App\Models\ChatConversation;
use App\Observers\ChatConversationObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register the LocationService as a singleton
        $this->app->singleton(\App\Services\LocationService::class, function ($app) {
            return new \App\Services\LocationService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ChatConversation::observe(ChatConversationObserver::class);
    }
}
