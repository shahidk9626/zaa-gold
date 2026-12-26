<?php

namespace Tests\Feature\Auth;

use App\Mail\WelcomeCustomerMail;
use App\Models\RegistrationOtp;
use App\Models\Role;
use App\Models\User;
use App\Services\Msg91Service;
use Carbon\Carbon;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SignupMobileOtpTest extends TestCase
{
    use RefreshDatabase;

    protected ?string $capturedOtp = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessControlSeeder::class);

        config([
            'services.msg91.auth_key' => 'test-key',
            'services.msg91.flow_id' => 'test-flow',
            'services.msg91.sender_id' => 'AURONG',
            'services.msg91.country_code' => '91',
            'services.msg91.otp_var' => 'OTP',
        ]);

        $this->fakeMsg91Success();
    }

    protected function fakeMsg91Success(): void
    {
        $this->capturedOtp = null;
        Http::fake(function ($request) {
            // MSG91 OTP API: OTP is carried in the JSON body as the template var.
            $data = $request->data();
            $this->capturedOtp = $data['OTP'] ?? null;

            return Http::response(['type' => 'success', 'request_id' => 'abc'], 200);
        });
    }

    protected function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Customer',
            'email' => 'customer_new@example.com',
            'phone' => '9876543210',
            'password' => 'SecurePassword123!',
            'password_confirmation' => 'SecurePassword123!',
        ], $overrides);
    }

    protected function sendOtp(array $overrides = [])
    {
        return $this->postJson(route('register.send-otp'), $this->validData($overrides));
    }

    /** 1 & 13: Sending OTP succeeds, stores only a hashed OTP, and calls MSG91. */
    public function test_send_otp_succeeds_and_stores_hashed_otp(): void
    {
        $this->sendOtp()->assertOk()->assertJson(['success' => true]);

        $this->assertNotNull($this->capturedOtp);
        $record = RegistrationOtp::where('mobile_number', '9876543210')->first();
        $this->assertNotNull($record);
        // Raw OTP is never stored.
        $this->assertNotEquals($this->capturedOtp, $record->otp_hash);
        $this->assertEquals(64, strlen($record->otp_hash)); // sha256 hex

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/api/v5/otp')
                && str_contains($request->url(), 'mobile=919876543210')
                && $request->hasHeader('authkey', 'test-key')
                && $request['OTP'] === $this->capturedOtp;
        });
    }

    /** 2, 3 & 18: No signup OTP is sent to email. */
    public function test_send_otp_does_not_create_email_otp(): void
    {
        $this->sendOtp()->assertOk();

        $this->assertDatabaseMissing('email_otps', ['email' => 'customer_new@example.com']);
        $this->assertDatabaseCount('email_otps', 0);
    }

    /** 4: Correct OTP verification succeeds. */
    public function test_correct_otp_verifies(): void
    {
        $this->sendOtp()->assertOk();

        $this->postJson(route('register.verify-otp'), [
            'phone' => '9876543210',
            'otp' => $this->capturedOtp,
        ])->assertOk()->assertJson(['success' => true]);

        $record = RegistrationOtp::where('mobile_number', '9876543210')->first();
        $this->assertNotNull($record->verified_at);
    }

    /** 5: Incorrect OTP is rejected. */
    public function test_incorrect_otp_is_rejected(): void
    {
        $this->sendOtp()->assertOk();

        $this->postJson(route('register.verify-otp'), [
            'phone' => '9876543210',
            'otp' => '000000',
        ])->assertStatus(422)->assertJson(['success' => false]);
    }

    /** 6: Expired OTP is rejected. */
    public function test_expired_otp_is_rejected(): void
    {
        $this->sendOtp()->assertOk();
        $otp = $this->capturedOtp;

        Carbon::setTestNow(Carbon::now()->addMinutes(6));

        $this->postJson(route('register.verify-otp'), [
            'phone' => '9876543210',
            'otp' => $otp,
        ])->assertStatus(422)->assertJson(['reason' => 'expired']);

        Carbon::setTestNow();
    }

    /** 7: A verified OTP cannot be reused after registration consumes it. */
    public function test_otp_is_single_use_after_registration(): void
    {
        Mail::fake();
        $this->sendOtp()->assertOk();
        $otp = $this->capturedOtp;

        $this->postJson(route('register.verify-otp'), ['phone' => '9876543210', 'otp' => $otp])->assertOk();
        $this->post('/register', $this->validData())->assertRedirect(route('customer.dashboard'));

        // OTP row consumed.
        $this->assertDatabaseCount('registration_otps', 0);
    }

    /** 8: More than 5 incorrect attempts invalidates the OTP. */
    public function test_more_than_five_incorrect_attempts_blocks_otp(): void
    {
        $this->sendOtp()->assertOk();
        $correct = $this->capturedOtp;

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('register.verify-otp'), ['phone' => '9876543210', 'otp' => '111111'])
                ->assertStatus(422);
        }

        // Even the correct OTP is now rejected (too many attempts).
        $this->postJson(route('register.verify-otp'), ['phone' => '9876543210', 'otp' => $correct])
            ->assertStatus(422)->assertJson(['reason' => 'too_many_attempts']);
    }

    /** 9: Resend before cooldown is throttled. */
    public function test_resend_before_cooldown_is_throttled(): void
    {
        $this->sendOtp()->assertOk();

        $this->postJson(route('register.resend-otp'), ['phone' => '9876543210'])
            ->assertStatus(429);
    }

    /** 10: Resend after cooldown succeeds and invalidates the previous OTP. */
    public function test_resend_after_cooldown_succeeds(): void
    {
        $this->sendOtp()->assertOk();
        $firstOtp = $this->capturedOtp;

        Carbon::setTestNow(Carbon::now()->addSeconds(31));

        $this->postJson(route('register.resend-otp'), ['phone' => '9876543210'])
            ->assertOk()->assertJson(['success' => true]);
        $secondOtp = $this->capturedOtp;

        // Old OTP no longer verifies; only the newest is active.
        $this->postJson(route('register.verify-otp'), ['phone' => '9876543210', 'otp' => $firstOtp])
            ->assertStatus(422);
        $this->postJson(route('register.verify-otp'), ['phone' => '9876543210', 'otp' => $secondOtp])
            ->assertOk();

        Carbon::setTestNow();
    }

    /** 11: Duplicate mobile number is rejected at send time. */
    public function test_duplicate_mobile_rejected(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        User::create([
            'name' => 'Existing', 'email' => 'existing@example.com',
            'phone' => '9876543210', 'password' => bcrypt('x'),
            'role_id' => $customerRole->id, 'status' => 'active',
        ]);

        $this->sendOtp(['phone' => '9876543210'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    /** 12: Duplicate email is rejected at send time. */
    public function test_duplicate_email_rejected(): void
    {
        $customerRole = Role::where('slug', 'customer')->first();
        User::create([
            'name' => 'Existing', 'email' => 'customer_new@example.com',
            'phone' => '9000000000', 'password' => bcrypt('x'),
            'role_id' => $customerRole->id, 'status' => 'active',
        ]);

        $this->sendOtp()->assertStatus(422)->assertJsonValidationErrors('email');
    }

    /** 14: MSG91 failure response does not mark the OTP as sent. */
    public function test_msg91_failure_does_not_persist_otp(): void
    {
        // Force the gateway to report failure.
        $this->mock(Msg91Service::class, function ($mock) {
            $mock->shouldReceive('sendOtp')->andReturn(false);
        });

        $this->sendOtp()->assertStatus(502)->assertJson(['success' => false]);

        $this->assertDatabaseCount('registration_otps', 0);
    }

    /** 15, 16, 17 & 19: Full registration after verification creates a hashed,
     *  customer-role user with the referrer applied, and requires verification. */
    public function test_full_registration_after_verification(): void
    {
        Mail::fake();

        // A referrer customer.
        $customerRole = Role::where('slug', 'customer')->first();
        $referrer = User::create([
            'name' => 'Referrer', 'email' => 'ref@example.com',
            'phone' => '9000000001', 'password' => bcrypt('x'),
            'role_id' => $customerRole->id, 'status' => 'active',
        ]);

        $this->sendOtp()->assertOk();
        $this->postJson(route('register.verify-otp'), ['phone' => '9876543210', 'otp' => $this->capturedOtp])->assertOk();

        $this->post('/register', $this->validData(['referral_code' => $referrer->referral_code]))
            ->assertRedirect(route('customer.dashboard'));

        $user = User::where('email', 'customer_new@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('active', $user->status);
        $this->assertNotNull($user->mobile_verified_at);
        $this->assertEquals($customerRole->id, $user->role_id);
        $this->assertEquals($referrer->id, $user->referred_by_staff_id);
        $this->assertTrue(Hash::check('SecurePassword123!', $user->password));
        $this->assertTrue(Auth::check());
        $this->assertDatabaseHas('customer_details', ['user_id' => $user->id]);

        Mail::assertQueued(WelcomeCustomerMail::class);
    }

    /** 16 (negative): Registration is blocked without a verified OTP. */
    public function test_registration_blocked_without_verified_otp(): void
    {
        $this->sendOtp()->assertOk();
        // Note: no verify step.

        $this->from('/register')->post('/register', $this->validData())
            ->assertRedirect('/register')
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'customer_new@example.com']);
    }

    /** 19: Max 5 OTP sends per mobile per hour. */
    public function test_mobile_hourly_send_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->sendOtp()->assertOk();
            Carbon::setTestNow(Carbon::now()->addSeconds(31)); // clear cooldown
        }

        // 6th within the hour is rate limited for the mobile.
        $this->sendOtp()->assertStatus(429);

        Carbon::setTestNow();
    }

    /** 20: Max 10 OTP sends per IP per hour (across mobiles). */
    public function test_ip_hourly_send_limit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            // Different mobile each time so the per-mobile limit is not hit.
            $phone = '98765432'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->sendOtp([
                'phone' => $phone,
                'email' => "u{$i}@example.com",
            ])->assertOk();
        }

        $this->sendOtp(['phone' => '9112223334', 'email' => 'over@example.com'])
            ->assertStatus(429);

        Carbon::setTestNow();
    }
}
