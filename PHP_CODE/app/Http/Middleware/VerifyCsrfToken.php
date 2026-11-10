<?php

namespace App\Http\Middleware;

if (!class_exists('App\Http\Middleware\BaseCsrfMiddleware')) {
    if (class_exists(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class)) {
        class_alias(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, 'App\Http\Middleware\BaseCsrfMiddleware');
    } else {
        class_alias(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class, 'App\Http\Middleware\BaseCsrfMiddleware');
    }
}

class VerifyCsrfToken extends BaseCsrfMiddleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'webhook/*',
        'subscription/webhook/*',
        'subscription/webhook/razorpay',
        'subscription/webhook/stripe',
        'subscription/webhook/paystack',
        'subscription/webhook/flutterwave',
        'payment/status',
        'payment/cancel',
        'contact',
        'api/*'
    ];
}
