<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around the MSG91 OTP API (/api/v5/otp) for sending the signup
 * OTP by SMS. The mobile number and template id are passed as query
 * parameters and the OTP value is sent in the JSON body as the template
 * variable, matching the MSG91 OTP endpoint schema:
 *
 *   POST /api/v5/otp?mobile=<91XXXXXXXXXX>&template_id=<TEMPLATE_ID>
 *   header: authkey: <AUTH_KEY>
 *   body:   {"OTP": "123456"}
 *
 * Secrets (auth key) and OTP values are never written to logs or returned
 * to callers. Callers receive only a boolean success indicator.
 */
class Msg91Service
{
    /**
     * Send an OTP to a mobile number through the MSG91 OTP API.
     *
     * @param  string  $mobileWithCountryCode  Digits only, including country code (e.g. 919876543210).
     * @param  string  $otp  The raw OTP value to inject into the template variable.
     * @return bool True only when MSG91 confirms acceptance.
     */
    public function sendOtp(string $mobileWithCountryCode, string $otp): bool
    {
        $config = config('services.msg91');

        $authKey = $config['auth_key'] ?? null;
        $templateId = $config['flow_id'] ?? null;

        if (empty($authKey) || empty($templateId)) {
            Log::error('MSG91 is not configured (missing auth key or template id); OTP SMS not sent.');

            return false;
        }

        $endpoint = rtrim($config['base_url'] ?? 'https://control.msg91.com', '/').'/api/v5/otp';

        // Query parameters: mobile and template_id (as per the MSG91 OTP API).
        $url = $endpoint.'?'.http_build_query([
            'mobile' => $mobileWithCountryCode,
            'template_id' => $templateId,
        ]);

        // The OTP value is sent as the template variable in the JSON body.
        $otpVar = $config['otp_var'] ?: 'OTP';
        $body = [
            $otpVar => $otp,
        ];

        try {
            $response = Http::timeout($config['timeout'] ?? 10)
                ->connectTimeout($config['timeout'] ?? 10)
                ->withHeaders([
                    'authkey' => $authKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post($url, $body);
        } catch (\Throwable $e) {
            // Never include the auth key or OTP in logs.
            Log::error('MSG91 request failed for mobile ending '.$this->maskMobile($mobileWithCountryCode).': '.$e->getMessage());

            return false;
        }

        if (! $response->successful()) {
            Log::error('MSG91 returned HTTP '.$response->status().' for mobile ending '.$this->maskMobile($mobileWithCountryCode));

            return false;
        }

        $json = $response->json();

        // MSG91 returns {"type":"success", ...} on acceptance and
        // {"type":"error", "message":"..."} on failure.
        $type = is_array($json) ? ($json['type'] ?? null) : null;

        if ($type === 'error') {
            Log::error('MSG91 reported an error for mobile ending '.$this->maskMobile($mobileWithCountryCode).': '.(is_array($json) ? ($json['message'] ?? 'unknown') : 'unknown'));

            return false;
        }

        return true;
    }

    /**
     * Mask a mobile number for safe logging (keep only the last 4 digits).
     */
    protected function maskMobile(string $mobile): string
    {
        return substr($mobile, -4);
    }
}
