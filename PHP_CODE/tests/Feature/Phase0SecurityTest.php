<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase0SecurityTest extends TestCase
{
    public function test_public_register_route_is_disabled(): void
    {
        $this->assertFalse(Route::has('register'));
    }

    public function test_email_verify_route_requires_auth_middleware(): void
    {
        $route = Route::getRoutes()->match(request()->create('/email/verify', 'GET'));
        $this->assertContains('auth', $route->gatherMiddleware());
    }

    public function test_login_and_2fa_routes_have_auth_login_throttle(): void
    {
        $loginRoute = Route::getRoutes()->match(request()->create('/login', 'POST'));
        $twoFaRoute = Route::getRoutes()->match(request()->create('/2fa-code', 'POST'));

        $this->assertContains('throttle:auth-login', $loginRoute->gatherMiddleware());
        $this->assertContains('throttle:auth-login', $twoFaRoute->gatherMiddleware());
        $this->assertNotNull(RateLimiter::limiter('auth-login'));
    }

    public function test_2fa_code_route_rejects_unauthenticated_session_without_2fa_user(): void
    {
        $response = $this->post('/2fa-code', [
            'two_factor_secret' => '123456',
        ]);

        $response->assertRedirect('/login');
    }

    public function test_razorpay_webhook_rejects_missing_signature(): void
    {
        $response = $this->postJson('/subscription/webhook/razorpay', [
            'event' => 'payment.captured',
        ]);

        $response->assertStatus(400);
    }
}
