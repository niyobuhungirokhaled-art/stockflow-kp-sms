<?php

namespace Tests\Feature;

use App\Models\User;
use App\Http\Middleware\{ManagerBranchAccess, SetBusinessTimezone, RedirectIfAuthenticated};
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class NavigationRecoveryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // These recovery routes do not depend on tenant databases or charts.
        $this->withoutMiddleware([ManagerBranchAccess::class, SetBusinessTimezone::class]);
        Route::middleware('web')->group(function () {
            Route::get('/recovery-test/denied', fn () => throw new AuthorizationException('Internal permission details'));
            Route::post('/recovery-test/expired', fn () => throw new TokenMismatchException());
            Route::get('/recovery-test/protected', fn () => 'Private')->middleware('auth');
            Route::post('/recovery-test/stock', fn () => throw ValidationException::withMessages(['stock' => 'Stock mismatch']));
            Route::get('/recovery-test/failure', fn () => abort(500));
        });
        Route::get('/api/recovery-test/denied', fn () => abort(403));
    }

    private function user(string $role): User
    {
        $user = new User(['name' => 'Test user', 'role' => $role, 'status' => 'active']);
        $user->id = 1;
        $user->setRelation('business', null);
        return $user;
    }

    public function test_browser_permission_denials_go_to_each_roles_dashboard(): void
    {
        foreach (['super_admin' => 'superadmin.dashboard', 'seller' => 'tenant.dashboard', 'business_owner' => 'tenant.dashboard', 'manager' => 'tenant.dashboard'] as $role => $route) {
            $this->actingAs($this->user($role));
            $this->get('/recovery-test/denied')->assertRedirect(route($route))
                ->assertSessionHas('navigation_notice', __('navigation_recovery.access_denied'));
        }
    }

    public function test_expired_pages_keep_authenticated_users_and_refresh_the_token(): void
    {
        $this->actingAs($this->user('seller'));
        $this->withSession(['_token' => 'old-token', 'url.intended' => '/recovery-test/denied'])
            ->post('/recovery-test/expired')->assertRedirect(route('tenant.dashboard'))
            ->assertSessionHas('navigation_notice', __('navigation_recovery.page_expired'))
            ->assertSessionMissing('url.intended');
        $this->assertNotSame('old-token', session()->token());
        $this->assertAuthenticated();
    }

    public function test_guests_with_expired_pages_go_to_login_with_a_notice(): void
    {
        $this->post('/recovery-test/expired')->assertRedirect(route('login'))
            ->assertSessionHas('navigation_notice', __('navigation_recovery.session_expired'));
        $this->get('/recovery-test/protected')->assertRedirect(route('login'))
            ->assertSessionHas('navigation_notice');
    }

    public function test_expired_login_posts_redirect_to_a_fresh_login_page(): void
    {
        Route::post('/login', fn () => throw new TokenMismatchException())->middleware('web');
        $this->post('/login')->assertRedirect(route('login'));
    }

    public function test_json_ajax_and_api_calls_keep_their_error_statuses(): void
    {
        $this->actingAs($this->user('seller'));
        $this->getJson('/recovery-test/denied')->assertForbidden();
        $this->postJson('/recovery-test/expired')->assertStatus(419);
        $this->get('/recovery-test/denied', ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
        $this->get('/api/recovery-test/denied')->assertForbidden();
        $this->postJson('/recovery-test/stock')->assertUnprocessable()->assertJsonValidationErrors('stock');
    }

    public function test_dashboard_denial_does_not_create_a_redirect_loop(): void
    {
        $this->actingAs($this->user('seller'));
        Route::get('/tenant/dashboard', fn () => abort(403, 'Secret technical details'))->middleware('web');
        $this->get('/tenant/dashboard')->assertForbidden()
            ->assertSee(__('navigation_recovery.dashboard_unavailable'))
            ->assertDontSee('Secret technical details');
    }

    public function test_generic_dashboard_and_guest_middleware_respect_roles(): void
    {
        foreach (['seller' => 'tenant.dashboard', 'super_admin' => 'superadmin.dashboard', 'business_owner' => 'tenant.dashboard'] as $role => $route) {
            $this->actingAs($this->user($role));
            $this->get('/dashboard')->assertRedirect(route($route));
            $response = app(RedirectIfAuthenticated::class)->handle(Request::create('/login'), fn () => response('Login'));
            $this->assertSame(route($route), $response->getTargetUrl());
        }
    }

    public function test_server_failures_are_not_silently_redirected_and_notice_is_escaped(): void
    {
        $this->get('/recovery-test/failure')->assertStatus(500);
        $this->withViewErrors([]);
        $html = view('layouts.partials.navigation-notice')->with([]);
        session()->flash('navigation_notice', '<script>alert(1)</script>');
        $this->assertStringContainsString('&lt;script&gt;', $html->render());
    }
}
