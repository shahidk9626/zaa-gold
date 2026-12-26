<?php

namespace Tests\Feature\Auth;

use App\Models\CustomerDetail;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LoginWithEmailOrMobileTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);

        $customerRole = Role::where('slug', 'customer')->first();
        $this->customer = User::create([
            'name' => 'Verified Customer',
            'email' => 'verified@example.com',
            'phone' => '9876501234',
            'password' => bcrypt('password'),
            'role_id' => $customerRole->id,
            'status' => 'active',
            'mobile_verified_at' => now(),
        ]);
        CustomerDetail::create([
            'user_id' => $this->customer->id,
            'slug' => 'verified-customer',
        ]);
    }

    /** 20: Login using email and password. */
    public function test_login_with_email_and_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'verified@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->customer->id, Auth::id());
    }

    /** 21: Login using mobile number and password. */
    public function test_login_with_mobile_and_password(): void
    {
        $response = $this->post('/login', [
            'email' => '9876501234', // identifier field accepts a mobile number
            'password' => 'password',
        ]);

        $response->assertRedirect(route('customer.dashboard'));
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->customer->id, Auth::id());
    }

    /** Password authentication is preserved — wrong password is rejected. */
    public function test_wrong_password_is_rejected_for_both_identifiers(): void
    {
        $this->post('/login', ['email' => 'verified@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertFalse(Auth::check());

        $this->post('/login', ['email' => '9876501234', 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertFalse(Auth::check());
    }

    /** A mobile-verified customer is not blocked by the signup verification gate. */
    public function test_mobile_verified_customer_not_blocked(): void
    {
        $this->assertNull($this->customer->email_verified_at);

        $this->post('/login', [
            'email' => 'verified@example.com',
            'password' => 'password',
        ])->assertRedirect(route('customer.dashboard'));

        $this->assertTrue(Auth::check());
    }
}
