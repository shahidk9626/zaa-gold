<?php

namespace Tests\Feature;

use App\Mail\CustomerOtpMail;
use App\Mail\WelcomeCustomerMail;
use App\Models\CustomerDetail;
use App\Models\EmailOtp;
use App\Models\Role;
use App\Models\User;
use App\Services\OtpService;
use Carbon\Carbon;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerOtpTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected $staff;

    protected $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);

        // Fetch seeded roles
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        $staffRole = Role::where('slug', 'staff')->first();
        $customerRole = Role::where('slug', 'customer')->first();

        // Admin User (already created by seeder, but let's fetch it)
        $this->admin = User::where('email', 'admin@zaagold.com')->first();

        // Create a staff user
        $this->staff = User::create([
            'name' => 'Staff User',
            'email' => 'staff@zaagold.com',
            'password' => bcrypt('password'),
            'role_id' => $staffRole->id,
            'status' => 'active',
        ]);

        // Create an unverified customer
        $this->customer = User::create([
            'name' => 'Customer User',
            'email' => 'customer@zaagold.com',
            'phone' => '9876500000',
            'password' => bcrypt('password'),
            'role_id' => $customerRole->id,
            'status' => 'inactive',
        ]);

        $slug = Str::slug($this->customer->name.'-'.Str::random(5));
        CustomerDetail::create([
            'user_id' => $this->customer->id,
            'slug' => $slug,
        ]);
    }

    /**
     * Configure MSG91 and fake a successful SMS send, capturing the raw OTP.
     * Returns an object whose ->otp property holds the last captured OTP.
     */
    protected function fakeMsg91(): object
    {
        config([
            'services.msg91.auth_key' => 'test-key',
            'services.msg91.flow_id' => 'test-flow',
            'services.msg91.otp_var' => 'OTP',
        ]);

        $capture = new class
        {
            public ?string $otp = null;
        };

        Http::fake(function ($request) use ($capture) {
            $data = $request->data();
            $capture->otp = $data['OTP'] ?? null;

            return Http::response(['type' => 'success'], 200);
        });

        return $capture;
    }

    /**
     * Signup verification now uses mobile SMS OTP (MSG91), not email OTP.
     * Posting to /register without a verified mobile OTP must be rejected and
     * must NOT create a user or send any email OTP.
     */
    public function test_customer_registration_requires_mobile_otp_and_sends_no_email_otp(): void
    {
        Mail::fake();

        $registerData = [
            'name' => 'New Customer',
            'email' => 'newcustomer@zaagold.com',
            'phone' => '9123456780',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ];

        $response = $this->from('/register')->post('/register', $registerData);

        // Rejected because the mobile number was never verified.
        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('phone');

        // No account created.
        $this->assertDatabaseMissing('users', ['email' => 'newcustomer@zaagold.com']);

        // No email OTP generated and no OTP email queued for signup.
        $this->assertDatabaseMissing('email_otps', [
            'email' => 'newcustomer@zaagold.com',
            'purpose' => 'registration',
        ]);
        Mail::assertNotQueued(CustomerOtpMail::class);
    }

    /**
     * Test login block for unverified customer.
     */
    public function test_unverified_customer_cannot_login(): void
    {
        $response = $this->post('/login', [
            'email' => 'customer@zaagold.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('customer.verify-email-view'));
        $this->assertEquals('customer@zaagold.com', session('verify_email'));
        $this->assertFalse(Auth::check());
    }

    /**
     * Test successful OTP verification logs the customer in and sends welcome mail.
     */
    public function test_successful_registration_otp_verification(): void
    {
        Mail::fake();

        // Generate OTP
        $otpService = app(OtpService::class);
        $result = $otpService->generateAndSendOtp($this->customer, 'registration');
        $rawOtp = $result['otp'];

        // Set session
        session(['verify_email' => 'customer@zaagold.com']);

        $response = $this->post(route('customer.verify-email'), [
            'otp' => $rawOtp,
        ]);

        $response->assertRedirect(route('customer.dashboard'));

        // Verify customer status updated to active
        $this->customer->refresh();
        $this->assertEquals('active', $this->customer->status);
        $this->assertNotNull($this->customer->email_verified_at);

        // Verify logged in
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->customer->id, Auth::id());

        // Verify welcome email is sent (standard Mail welcome, queued)
        Mail::assertQueued(WelcomeCustomerMail::class, function ($mail) {
            return $mail->hasTo('customer@zaagold.com');
        });

        // Verify OTP record deleted
        $this->assertDatabaseMissing('email_otps', [
            'user_id' => $this->customer->id,
            'purpose' => 'registration',
        ]);
    }

    /**
     * Test verification attempts limit (5 attempts).
     */
    public function test_otp_verification_failed_attempts_throttle(): void
    {
        $otpService = app(OtpService::class);
        $otpService->generateAndSendOtp($this->customer, 'registration');

        session(['verify_email' => 'customer@zaagold.com']);

        // 5 failed attempts
        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('customer.verify-email'), [
                'otp' => '000000', // incorrect
            ]);
            $response->assertSessionHasErrors('otp');
        }

        // OTP should now be invalidated/deleted
        $this->assertDatabaseMissing('email_otps', [
            'user_id' => $this->customer->id,
            'purpose' => 'registration',
        ]);
    }

    /**
     * Test OTP expiry constraint.
     */
    public function test_expired_otp_is_invalid(): void
    {
        $otpService = app(OtpService::class);
        $otpService->generateAndSendOtp($this->customer, 'registration');

        // Move time forward by 11 minutes
        Carbon::setTestNow(Carbon::now()->addMinutes(11));

        session(['verify_email' => 'customer@zaagold.com']);

        $response = $this->post(route('customer.verify-email'), [
            'otp' => '123456',
        ]);

        $response->assertSessionHasErrors('otp');
        $this->assertFalse(Auth::check());

        Carbon::setTestNow(); // Reset time
    }

    /**
     * Test resend throttling (60 seconds constraint).
     */
    public function test_resend_otp_throttling_and_previous_invalidation(): void
    {
        Mail::fake();

        $otpService = app(OtpService::class);
        $otpService->generateAndSendOtp($this->customer, 'registration');

        // First OTP generated
        $firstOtp = EmailOtp::where('user_id', $this->customer->id)->first();
        $firstOtpHash = $firstOtp->otp;

        session(['verify_email' => 'customer@zaagold.com']);

        // Try to resend immediately (should fail/throttle)
        $response = $this->post(route('customer.resend-email-otp'));
        $response->assertSessionHas('error');

        // Move time forward by 61 seconds
        Carbon::setTestNow(Carbon::now()->addSeconds(61));

        // Resend (should succeed)
        $response = $this->post(route('customer.resend-email-otp'));
        $response->assertSessionHas('status');

        // Verify first OTP was deleted/invalidated and a new one was created
        $this->assertDatabaseMissing('email_otps', [
            'otp' => $firstOtpHash,
        ]);
        $this->assertDatabaseHas('email_otps', [
            'user_id' => $this->customer->id,
            'purpose' => 'registration',
        ]);

        Carbon::setTestNow(); // Reset time
    }

    /**
     * Customer forgot-password now sends a mobile SMS OTP (MSG91), not email.
     */
    public function test_customer_forgot_password_sends_mobile_otp(): void
    {
        Mail::fake();
        $this->fakeMsg91();

        $response = $this->post('/forgot-password', [
            'email' => 'customer@zaagold.com', // identifier may be email or mobile
        ]);

        $response->assertRedirect(route('customer.verify-forgot-password-view'));
        $this->assertEquals($this->customer->id, session('reset_password_user_id'));
        $this->assertEquals('9876500000', session('reset_password_mobile'));

        // OTP persisted for the mobile under the password_reset purpose.
        $this->assertDatabaseHas('registration_otps', [
            'mobile_number' => '9876500000',
            'purpose' => 'password_reset',
        ]);

        // No signup/forgot email OTP sent.
        Mail::assertNotQueued(CustomerOtpMail::class);
        $this->assertDatabaseMissing('email_otps', ['purpose' => 'forgot_password']);
    }

    /**
     * Full mobile-OTP password reset flow updates the password.
     */
    public function test_customer_password_reset_flow_completed(): void
    {
        $captured = $this->fakeMsg91();

        // Request OTP (sent to mobile).
        $this->post('/forgot-password', ['email' => 'customer@zaagold.com'])
            ->assertRedirect(route('customer.verify-forgot-password-view'));

        $this->assertNotNull($captured->otp);

        // Verify OTP.
        $response = $this->post(route('customer.verify-forgot-password'), [
            'otp' => $captured->otp,
        ]);

        $response->assertRedirect(route('customer.reset-password-view'));
        $this->assertTrue(session('reset_password_otp_verified'));

        // Reset Password.
        $response = $this->post(route('customer.reset-password'), [
            'password' => 'NewSecurePassword123!',
            'password_confirmation' => 'NewSecurePassword123!',
        ]);

        $response->assertRedirect(route('login'));

        // Verify password hash updated.
        $this->customer->refresh();
        $this->assertTrue(Hash::check('NewSecurePassword123!', $this->customer->password));

        // OTP consumed (single-use).
        $this->assertDatabaseMissing('registration_otps', [
            'mobile_number' => '9876500000',
            'purpose' => 'password_reset',
        ]);

        // Verify activity logs created.
        $this->assertDatabaseHas('activity_logs', [
            'module_name' => 'customer_otp',
            'action_type' => 'password_reset_completed',
            'record_id' => $this->customer->id,
        ]);
    }

    /**
     * Test Admin login and forgot password links are completely unaffected.
     */
    public function test_admin_login_and_forgot_password_are_unaffected(): void
    {
        Mail::fake();

        // 1. Admin login (should succeed without OTP check)
        $response = $this->post('/login', [
            'email' => 'admin@zaagold.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->admin->id, Auth::id());

        // Logout
        Auth::logout();

        // 2. Admin forgot password (should trigger default Breeze token reset)
        $response = $this->post('/forgot-password', [
            'email' => 'admin@zaagold.com',
        ]);

        // Standard Breeze password reset redirects back with status link sent
        $response->assertRedirect();
        $response->assertSessionHas('status');

        // Confirm no OTP record was created for admin in email_otps
        $this->assertDatabaseMissing('email_otps', [
            'email' => 'admin@zaagold.com',
        ]);
    }

    /**
     * Test Staff login and forgot password links are completely unaffected.
     */
    public function test_staff_login_and_forgot_password_are_unaffected(): void
    {
        Mail::fake();

        // 1. Staff login (should succeed without OTP check)
        $response = $this->post('/login', [
            'email' => 'staff@zaagold.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertTrue(Auth::check());
        $this->assertEquals($this->staff->id, Auth::id());

        // Logout
        Auth::logout();

        // 2. Staff forgot password (should trigger default Breeze token reset)
        $response = $this->post('/forgot-password', [
            'email' => 'staff@zaagold.com',
        ]);

        // Standard Breeze password reset redirects back with status link sent
        $response->assertRedirect();
        $response->assertSessionHas('status');

        // Confirm no OTP record was created for staff in email_otps
        $this->assertDatabaseMissing('email_otps', [
            'email' => 'staff@zaagold.com',
        ]);
    }
}
