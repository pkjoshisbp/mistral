<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    public function handle($request, \Closure $next)
    {
        try {
            return parent::handle($request, $next);
        } catch (\Illuminate\Session\TokenMismatchException $exception) {
            if (!$request->isMethod('POST') || !$request->is('login') || $request->expectsJson()) {
                throw $exception;
            }

            // Never authenticate or replay credentials after a failed CSRF check.
            // Redirect through the session middleware so the fresh page has a usable cookie.
            return redirect()->route('login')
                ->with('error', 'Your login session expired. Please enter your password and try again.')
                ->header('Cache-Control', 'no-store, private, max-age=0');
        }
    }

    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'widget/*',
        'paypal/webhook',
        'razorpay/webhook',
        'razorpay/webhook-test',
        'email/webhooks/*',
        'analytics/track', // Public analytics endpoint (widget + site events) - stateless
        'shopify/webhooks', // Shopify webhooks verified via HMAC
    ];
}
