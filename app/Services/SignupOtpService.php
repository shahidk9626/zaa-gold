<?php

namespace App\Services;

/**
 * Mobile (SMS) OTP for public customer signup. See {@see MobileOtpService}
 * for the shared generation/verification/rate-limiting logic.
 */
class SignupOtpService extends MobileOtpService
{
    protected function profile(): string
    {
        return 'signup';
    }

    protected function purpose(): string
    {
        return config('otp.signup.purpose', 'registration');
    }
}
