<?php

namespace App\Services;

/**
 * Mobile (SMS) OTP for the customer forgot-password flow. See
 * {@see MobileOtpService} for the shared generation/verification/rate-limiting
 * logic. Records are scoped by the "password_reset" purpose, independent of
 * signup OTPs.
 */
class PasswordResetOtpService extends MobileOtpService
{
    protected function profile(): string
    {
        return 'password_reset';
    }

    protected function purpose(): string
    {
        return config('otp.password_reset.purpose', 'password_reset');
    }
}
