<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireRegistrationEmailVerification;
use App\Models\User;
use Illuminate\Http\Request;
use Tests\TestCase;

class RegistrationEmailVerificationTest extends TestCase
{
    private function check(User $user, string $path, string $name = 'test.protected')
    {
        $request = Request::create($path);
        $route = new \Illuminate\Routing\Route('GET', $path, []);
        $route->name($name);
        $request->setRouteResolver(fn () => $route);
        $request->setUserResolver(fn () => $user);

        return (new RequireRegistrationEmailVerification)->handle($request, fn () => response('allowed'));
    }

    public function test_new_unverified_user_is_blocked_on_web_and_api_but_can_verify(): void
    {
        $user = new User;
        $user->email_verification_required = true;
        $this->assertSame(route('verification.notice'), $this->check($user, '/tenant/dashboard')->getTargetUrl());
        $this->assertSame(403, $this->check($user, '/api/products')->getStatusCode());
        $this->assertSame('allowed', $this->check($user, '/email/verify', 'verification.notice')->getContent());
    }

    public function test_verified_and_existing_users_can_continue(): void
    {
        $user = new User;
        $user->email_verification_required = true;
        $user->email_verified_at = now();
        $this->assertSame('allowed', $this->check($user, '/tenant/dashboard')->getContent());
        $user->email_verified_at = null;
        $user->email_verification_required = false;
        $this->assertSame('allowed', $this->check($user, '/tenant/dashboard')->getContent());
    }
}
