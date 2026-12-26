<?php

namespace Tests\Feature\Auth;

use App\Services\Msg91Service;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Msg91ServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.msg91.auth_key' => 'secret-auth-key',
            'services.msg91.flow_id' => 'flow-123',
            'services.msg91.sender_id' => 'AURONG',
            'services.msg91.otp_var' => 'OTP',
            'services.msg91.base_url' => 'https://control.msg91.com',
        ]);
    }

    /** 13: A success response returns true with the correct OTP-API schema. */
    public function test_successful_response_returns_true(): void
    {
        Http::fake(['*/api/v5/otp*' => Http::response(['type' => 'success'], 200)]);

        $ok = app(Msg91Service::class)->sendOtp('919876543210', '123456');

        $this->assertTrue($ok);
        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'https://control.msg91.com/api/v5/otp')
                && str_contains($request->url(), 'mobile=919876543210')
                && str_contains($request->url(), 'template_id=flow-123')
                && $request->hasHeader('authkey', 'secret-auth-key')
                && $request['OTP'] === '123456';
        });
    }

    /** 14: An error-typed response returns false. */
    public function test_error_response_returns_false(): void
    {
        Http::fake(['*/api/v5/otp*' => Http::response(['type' => 'error', 'message' => 'nope'], 200)]);

        $this->assertFalse(app(Msg91Service::class)->sendOtp('919876543210', '123456'));
    }

    /** 14: A non-2xx response returns false. */
    public function test_http_error_returns_false(): void
    {
        Http::fake(['*/api/v5/otp*' => Http::response('server error', 500)]);

        $this->assertFalse(app(Msg91Service::class)->sendOtp('919876543210', '123456'));
    }

    /** Missing configuration fails safely without a request. */
    public function test_missing_config_returns_false(): void
    {
        config(['services.msg91.auth_key' => null]);
        Http::fake();

        $this->assertFalse(app(Msg91Service::class)->sendOtp('919876543210', '123456'));
        Http::assertNothingSent();
    }
}
