<?php

namespace Tests\Feature\Auth;

use App\Mail\CustomerOtpMail;
use App\Models\CustomerDetail;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ForgotPasswordMobileOtpTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected ?string $capturedOtp = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);

        config([
            'services.msg91.auth_key' => 'test-key',
            'services.msg91.flow_id' => 'test-flow',
            'services.msg91.country_code' => '91',
            'services.msg91.otp_var' => 'OTP',
        ]);

        $this->fakeMsg91();

        $customerRole = Role::where('slug', 'customer')->first();
        $this->customer = User::create([
            'name' => 'Reset Customer',
            'email' => 'reset@example.com',
            'phone' => '9876549999',
            'password' => bcrypt('OldPassword123!'),
            'role_id' => $customerRole->id,
            'status' => 'active',
            'mobile_verified_at' => now(),
        ]);
        CustomerDetail::create(['user_id' => $this->customer->id, 'slug' => 'reset-customer']);
    }

    protected function fakeMsg91(): void
    {
        $this->capturedOtp = null;
        Http::fake(function ($request) {
            $data = $request->data();
            $this->capturedOtp = $data['OTP'] ?? null;

            return Http::response(['type' => 'success'], 200);
        });
    }

    protected function requestOtp(string $identifier): void
    {
        $this->post('/forgot-password', ['email' => $identifier])
            ->assertRedirect(route('customer.verify-forgot-password-view'));
    }

    /** Requesting with a mobile number sends the OTP by SMS, not email. */
    public function test_request_by_mobile_sends_sms_otp(): void
    {
        Mail::fake();

        $this->requestOtp('9876549999');

        $this->assertNotNull($this->capturedOtp);
        $this->assertDatabaseHas('registration_otps', [
            'mobile_number' => '9876549999',
            'purpose' => 'password_reset',
        ]);
        Mail::assertNotQueued(CustomerOtpMail::class);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/api/v5/otp'));
    }

    /** Requesting with the email still delivers the OTP to the mobile. */
    public function test_request_by_email_sends_sms_otp(): void
    {
        $this->requestOtp('reset@example.com');

        $this->assertNotNull($this->capturedOtp);
        $this->assertEquals($this->customer->id, session('reset_password_user_id'));
    }

    /** Incorrect OTP is rejected. */
    public function test_incorrect_otp_rejected(): void
    {
        $this->requestOtp('9876549999');

        $this->post(route('customer.verify-forgot-password'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');
        $this->assertNull(session('reset_password_otp_verified'));
    }

    /** Expired OTP is rejected. */
    public function test_expired_otp_rejected(): void
    {
        $this->requestOtp('9876549999');
        $otp = $this->capturedOtp;

        Carbon::setTestNow(Carbon::now()->addMinutes(6));

        $this->post(route('customer.verify-forgot-password'), ['otp' => $otp])
            ->assertSessionHasErrors('otp');

        Carbon::setTestNow();
    }

    /** Resend before the cooldown is rejected; after cooldown it succeeds. */
    public function test_resend_cooldown(): void
    {
        $this->requestOtp('9876549999');

        $this->post(route('customer.resend-forgot-password-otp'))
            ->assertSessionHas('error');

        Carbon::setTestNow(Carbon::now()->addSeconds(31));

        $this->post(route('customer.resend-forgot-password-otp'))
            ->assertSessionHas('status');

        Carbon::setTestNow();
    }

    /** Full flow resets the password and consumes the OTP. */
    public function test_full_reset_flow(): void
    {
        $this->requestOtp('9876549999');

        $this->post(route('customer.verify-forgot-password'), ['otp' => $this->capturedOtp])
            ->assertRedirect(route('customer.reset-password-view'));

        $this->post(route('customer.reset-password'), [
            'password' => 'BrandNewPass123!',
            'password_confirmation' => 'BrandNewPass123!',
        ])->assertRedirect(route('login'));

        $this->customer->refresh();
        $this->assertTrue(Hash::check('BrandNewPass123!', $this->customer->password));
        $this->assertDatabaseMissing('registration_otps', [
            'mobile_number' => '9876549999',
            'purpose' => 'password_reset',
        ]);
    }

    /** Admin/staff password reset remains the standard email link — no SMS. */
    public function test_admin_reset_uses_email_link_not_sms(): void
    {
        Mail::fake();

        $response = $this->post('/forgot-password', ['email' => 'admin@zaagold.com']);

        $response->assertSessionHas('status');
        $this->assertDatabaseCount('registration_otps', 0);
        Http::assertNothingSent();
    }
}
