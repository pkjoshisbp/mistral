<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        \Illuminate\Auth\Events\Login::class => [
            \App\Listeners\RedirectAfterLogin::class,
        ],
        \App\Events\PaymentProcessed::class => [
            \App\Listeners\GenerateInvoiceOnPayment::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        Event::listen(\NotificationChannels\WebPush\Events\NotificationSent::class, function ($event) {
            \Illuminate\Support\Facades\Log::info('Web push provider accepted notification', [
                'subscription_id' => $event->subscription->id,
                'status_code' => $event->report->getResponse()?->getStatusCode(),
            ]);
        });

        Event::listen(\NotificationChannels\WebPush\Events\NotificationFailed::class, function ($event) {
            \Illuminate\Support\Facades\Log::warning('Web push provider rejected notification', [
                'subscription_id' => $event->subscription->id,
                'status_code' => $event->report->getResponse()?->getStatusCode(),
                'expired' => $event->report->isSubscriptionExpired(),
                'reason' => $event->report->getReason(),
            ]);
        });
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
