<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\SignupOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Handles the AJAX mobile OTP steps of the public signup form: sending,
 * resending, and verifying the SMS OTP before the account is created.
 */
class RegistrationOtpController extends Controller
{
    public function __construct(protected SignupOtpService $otp) {}

    /**
     * Validate the registration details and send an OTP to the mobile number.
     */
    public function send(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), RegisterRequest::registrationRules());

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        return $this->dispatchOtp($request);
    }

    /**
     * Resend an OTP to a mobile number. Only the mobile number is required so
     * a user can resend without re-triggering full form validation, but the
     * backend cooldown and hourly limits still apply.
     */
    public function resend(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'max:15', 'regex:/^\+?[0-9]{10,14}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        return $this->dispatchOtp($request);
    }

    /**
     * Verify a submitted OTP for a mobile number.
     */
    public function verify(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'phone' => ['required', 'string', 'max:15'],
            'otp' => ['required', 'string', 'digits:'.(int) config('otp.signup.length', 6)],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->otp->verify($request->input('phone'), $request->input('otp'));

        if ($result === 'verified') {
            // Bind the verified mobile to this session so only this browser
            // can complete registration with it.
            $request->session()->put('signup_verified_mobile', SignupOtpService::normalizeMobile($request->input('phone')));

            return response()->json([
                'success' => true,
                'message' => 'Mobile number verified successfully.',
            ]);
        }

        $messages = [
            'no_otp' => 'No OTP found. Please request a new one.',
            'expired' => 'This OTP has expired. Please request a new one.',
            'too_many_attempts' => 'Too many incorrect attempts. Please request a new OTP.',
            'invalid' => 'The OTP you entered is incorrect.',
        ];

        return response()->json([
            'success' => false,
            'message' => $messages[$result] ?? 'Verification failed. Please try again.',
            'reason' => $result,
        ], 422);
    }

    /**
     * Shared send/resend handling that maps the service result to a response.
     */
    protected function dispatchOtp(Request $request): JsonResponse
    {
        $result = $this->otp->generateAndSend(
            $request->input('phone'),
            $request->input('email'),
            $request->ip()
        );

        switch ($result['status']) {
            case 'sent':
                // A new OTP invalidates any prior verification for this session.
                $request->session()->forget('signup_verified_mobile');

                return response()->json([
                    'success' => true,
                    'message' => 'An OTP has been sent to your mobile number.',
                    'resend_seconds' => (int) config('otp.signup.resend_seconds', 30),
                    'expires_in' => (int) config('otp.signup.expiry_minutes', 5) * 60,
                ]);

            case 'cooldown':
                return response()->json([
                    'success' => false,
                    'message' => "Please wait {$result['retry_after']} seconds before requesting another OTP.",
                    'retry_after' => $result['retry_after'],
                ], 429);

            case 'rate_limited_mobile':
                return response()->json([
                    'success' => false,
                    'message' => 'Too many OTP requests for this mobile number. Please try again later.',
                ], 429);

            case 'rate_limited_ip':
                return response()->json([
                    'success' => false,
                    'message' => 'Too many OTP requests. Please try again later.',
                ], 429);

            case 'send_failed':
            default:
                return response()->json([
                    'success' => false,
                    'message' => 'We could not send the OTP right now. Please try again shortly.',
                ], 502);
        }
    }
}
