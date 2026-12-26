<?php

namespace App\Services;

use App\Models\RegistrationOtp;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Base service for mobile (SMS) OTPs sent via MSG91. Concrete subclasses pick
 * the config profile (under config/otp.php) and the purpose string used to
 * scope records in the shared mobile-OTP table. Only a keyed hash of the OTP
 * is persisted; the raw value is passed to the SMS gateway and never stored.
 */
abstract class MobileOtpService
{
    public function __construct(protected Msg91Service $msg91) {}

    /**
     * Config profile key under "otp." (e.g. "signup" or "password_reset").
     */
    abstract protected function profile(): string;

    /**
     * Purpose string that scopes OTP records in the table.
     */
    abstract protected function purpose(): string;

    protected function cfg(string $key, $default = null)
    {
        return config('otp.'.$this->profile().'.'.$key, $default);
    }

    /**
     * Normalize a user-supplied mobile number to digits only. This is the
     * canonical form stored against the OTP and matched on verification.
     */
    public static function normalizeMobile(string $raw): string
    {
        return preg_replace('/\D/', '', $raw);
    }

    /**
     * Mask a mobile number for display, revealing only the last 4 digits.
     */
    public static function maskNumber(string $raw): string
    {
        $digits = self::normalizeMobile($raw);
        $len = strlen($digits);

        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', $len - 4).substr($digits, -4);
    }

    /**
     * Build the fully-qualified number (country code + national number) that
     * MSG91 expects.
     */
    public static function toGatewayNumber(string $normalized): string
    {
        $cc = (string) config('services.msg91.country_code', '91');
        $digits = preg_replace('/\D/', '', $normalized);

        if ($digits === '') {
            return $digits;
        }

        // Already prefixed with the country code.
        if (str_starts_with($digits, $cc) && strlen($digits) > 10) {
            return $digits;
        }

        return $cc.$digits;
    }

    /**
     * Hash an OTP with a keyed HMAC so stored digests cannot be brute-forced
     * offline without the application key.
     */
    protected function hashOtp(string $otp): string
    {
        return hash_hmac('sha256', $otp, (string) config('app.key'));
    }

    /**
     * The latest OTP record for a mobile under this service's purpose.
     */
    public function latestOtp(string $rawMobile): ?RegistrationOtp
    {
        return RegistrationOtp::where('mobile_number', self::normalizeMobile($rawMobile))
            ->where('purpose', $this->purpose())
            ->latest('id')
            ->first();
    }

    /**
     * Generate and send a fresh OTP, enforcing resend cooldown and hourly
     * send limits per mobile number and per IP.
     *
     * @return array{status:string, retry_after?:int, expires_at?:Carbon, resend_at?:Carbon}
     */
    public function generateAndSend(string $rawMobile, ?string $email, ?string $ip): array
    {
        $mobile = self::normalizeMobile($rawMobile);
        $purpose = $this->purpose();
        $now = Carbon::now();

        // 1. Resend cooldown (based on the most recent send for this mobile).
        $cooldown = (int) $this->cfg('resend_seconds', 30);
        $latest = RegistrationOtp::where('mobile_number', $mobile)
            ->where('purpose', $purpose)
            ->latest('id')
            ->first();

        if ($latest) {
            $elapsed = $now->timestamp - $latest->created_at->timestamp;
            if ($elapsed < $cooldown) {
                return [
                    'status' => 'cooldown',
                    'retry_after' => $cooldown - $elapsed,
                ];
            }
        }

        // 2. Per-mobile hourly send limit.
        $maxPerMobile = (int) $this->cfg('max_sends_per_hour', 5);
        $mobileSends = RegistrationOtp::where('mobile_number', $mobile)
            ->where('purpose', $purpose)
            ->where('created_at', '>=', $now->copy()->subHour())
            ->count();

        if ($mobileSends >= $maxPerMobile) {
            return ['status' => 'rate_limited_mobile'];
        }

        // 3. Per-IP hourly send limit.
        if ($ip) {
            $maxPerIp = (int) $this->cfg('max_sends_per_ip_per_hour', 10);
            $ipSends = RegistrationOtp::where('ip_address', $ip)
                ->where('purpose', $purpose)
                ->where('created_at', '>=', $now->copy()->subHour())
                ->count();

            if ($ipSends >= $maxPerIp) {
                return ['status' => 'rate_limited_ip'];
            }
        }

        // 4. Generate a cryptographically secure numeric OTP.
        $otp = $this->generateOtp();

        // 5. Invalidate any previously active OTP for this mobile so only the
        //    newest one can ever verify.
        RegistrationOtp::where('mobile_number', $mobile)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->update(['expires_at' => $now]);

        // 6. Persist the hashed OTP.
        $expiresAt = $now->copy()->addMinutes((int) $this->cfg('expiry_minutes', 5));

        $record = RegistrationOtp::create([
            'mobile_number' => $mobile,
            'email' => $email,
            'otp_hash' => $this->hashOtp($otp),
            'purpose' => $purpose,
            'ip_address' => $ip,
            'expires_at' => $expiresAt,
            'attempts' => 0,
        ]);

        // 7. Send via MSG91. Do not treat the OTP as sent on failure.
        $sent = $this->msg91->sendOtp(self::toGatewayNumber($mobile), $otp);

        if (! $sent) {
            $record->delete();

            return ['status' => 'send_failed'];
        }

        return [
            'status' => 'sent',
            'expires_at' => $expiresAt,
            'resend_at' => $now->copy()->addSeconds($cooldown),
        ];
    }

    /**
     * Verify a submitted OTP against the latest active record for the mobile.
     * Uses a transaction with a row lock to prevent concurrent verification.
     *
     * @return string One of: verified, no_otp, expired, too_many_attempts, invalid.
     */
    public function verify(string $rawMobile, string $otp): string
    {
        $mobile = self::normalizeMobile($rawMobile);
        $purpose = $this->purpose();
        $maxAttempts = (int) $this->cfg('max_attempts', 5);

        return DB::transaction(function () use ($mobile, $purpose, $otp, $maxAttempts) {
            $record = RegistrationOtp::where('mobile_number', $mobile)
                ->where('purpose', $purpose)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                return 'no_otp';
            }

            if (! is_null($record->verified_at)) {
                // Already verified (idempotent success within the flow).
                return 'verified';
            }

            if (Carbon::now()->greaterThan($record->expires_at)) {
                return 'expired';
            }

            if ($record->attempts >= $maxAttempts) {
                return 'too_many_attempts';
            }

            $record->increment('attempts');

            if (! hash_equals($record->otp_hash, $this->hashOtp($otp))) {
                if ($record->attempts >= $maxAttempts) {
                    return 'too_many_attempts';
                }

                return 'invalid';
            }

            $record->forceFill(['verified_at' => Carbon::now()])->save();

            return 'verified';
        });
    }

    /**
     * Whether there is a currently valid, verified (but not yet consumed) OTP
     * for the given mobile — the gate that allows the protected action.
     */
    public function hasVerifiedOtp(string $rawMobile): bool
    {
        $record = $this->latestOtp($rawMobile);

        if (! $record || is_null($record->verified_at)) {
            return false;
        }

        // Verified OTPs remain usable for a short grace window so the user can
        // finish the flow, after which the pending verification lapses.
        $graceMinutes = (int) $this->cfg('expiry_minutes', 5) + 25;

        return $record->verified_at->greaterThanOrEqualTo(Carbon::now()->subMinutes($graceMinutes));
    }

    /**
     * Consume (single-use) all OTP records for a mobile after the protected
     * action completes, preventing replay.
     */
    public function consume(string $rawMobile): void
    {
        RegistrationOtp::where('mobile_number', self::normalizeMobile($rawMobile))
            ->where('purpose', $this->purpose())
            ->delete();
    }

    /**
     * Generate a cryptographically secure numeric OTP of the configured length.
     */
    protected function generateOtp(): string
    {
        $length = (int) $this->cfg('length', 6);
        $length = max(4, min(10, $length));

        $otp = '';
        for ($i = 0; $i < $length; $i++) {
            $otp .= (string) random_int(0, 9);
        }

        return $otp;
    }
}
