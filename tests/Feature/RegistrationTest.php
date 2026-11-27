<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Plan;
use App\Models\User;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a default plan
        Plan::create([
            'name' => 'Professional',
            'slug' => 'professional',
            'price' => 50000,
            'max_dukas' => 3,
            'description' => 'Perfect for growing businesses',
        ]);
    }

    public function test_registration_form_is_accessible()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Create Your Account');
    }

    public function test_new_user_can_register_and_starts_trial()
    {
        $plan = Plan::first();

        $userData = [
            'business_name' => 'Test Business',
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'plan_id' => $plan->id,
        ];

        $response = $this->post('/register', $userData);

        $response->assertRedirect('/tenant/dashboard');
        $this->assertAuthenticated();

        // Verify Business creation
        $business = Business::where('name', 'Test Business')->first();
        $this->assertNotNull($business);
        $this->assertEquals('trial', $business->subscription_status);
        $this->assertNotNull($business->subscription_ends_at);

        // Verify User creation
        $user = User::where('email', 'admin@test.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals($business->id, $user->business_id);
        $this->assertEquals('business_owner', $user->role);

        // Verify Subscription creation
        $subscription = Subscription::where('business_id', $business->id)->first();
        $this->assertNotNull($subscription);
        $this->assertEquals('trial', $subscription->status);
        $this->assertEquals($plan->id, $subscription->plan_id);
    }

    public function test_registration_requires_validation()
    {
        $response = $this->post('/register', []);

        $response->assertSessionHasErrors(['business_name', 'name', 'email', 'password', 'plan_id']);
    }

    public function test_registration_form_handles_invalid_plan_id_gracefully()
    {
        $response = $this->get('/register?plan=999');

        $response->assertStatus(200);
        $response->assertSee('Create Your Account');
        $response->assertDontSee('Selected Plan');
    }
}
