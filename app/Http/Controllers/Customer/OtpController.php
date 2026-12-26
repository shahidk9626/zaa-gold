<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeCustomerMail;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\MobileOtpService;
use App\Services\OtpService;
use App\Services\PasswordResetOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;

class OtpController extends Controller
{
    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    /**
     * Show Verify Email OTP form.
     */
    public function verifyEmailView()
    {
        $email = session('verify_email');
        if (! $email) {
            return redirect()->route('login')->with('error', 'Session expired. Please log in.');
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return redirect()->route('login')->with('error', 'User not found.');
        }

        $otpRecord = EmailOtp::where('user_id', $user->id)
            ->where('purpose', 'registration')
            ->latest()
            ->first();

        $expiresAt = $otpRecord ? $otpRecord->expires_at : now()->addMinutes(10);
        $resendAfter = $otpRecord ? $otpRecord->created_at->addSeconds(60) : now();

        return view('customer.auth.verify-email', [
            'email' => $email,
            'user' => $user,
            'expiresAt' => $expiresAt->toIso8601String(),
            'resendAfter' => $resendAfter->toIso8601String(),
        ]);
    }

    /**
     * Process Verify Email OTP.
     */
    public function verifyEmail(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|size:6',
        ]);

        $email = session('verify_email');
        if (! $email) {
            return redirect()->route('login')->with('error', 'Session expired. Please log in.');
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return redirect()->route('login')->with('error', 'User not found.');
        }

        if ($this->otpService->validateOtp($user, $request->otp, 'registration')) {
            // Activate account and mark email verified
            $user->status = 'active';
            $user->email_verified_at = now();
            $user->save();

            // Log the customer in
            Auth::login($user);

            // Send Welcome Email
            try {
                $user->load('customerDetail');
                Mail::to($user->email)->send(new WelcomeCustomerMail($user));
            } catch (\Exception $mailEx) {
                Log::error('Customer Welcome Email Failed: '.$mailEx->getMessage());
            }

            session()->forget('verify_email');

            return redirect()->route('customer.dashboard')
                ->with('status', 'Email verified successfully! Welcome to your dashboard.');
        }

        return back()->withErrors(['otp' => 'Invalid or expired OTP. Please try again.']);
    }

    /**
     * Resend Verify Email OTP.
     */
    public function resendEmailOtp()
    {
        $email = session('verify_email');
        if (! $email) {
            return redirect()->route('login')->with('error', 'Session expired. Please log in.');
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return redirect()->route('login')->with('error', 'User not found.');
        }

        $result = $this->otpService->resendOtp($user, 'registration');

        if ($result['status'] === 'throttled') {
            return back()->with('error', "Please wait {$result['seconds_remaining']} seconds before requesting a new OTP.");
        }

        if (! $result['mail_sent']) {
            return back()->with('warning', 'OTP was regenerated, but we could not send the email. Please try again later.');
        }

        return back()->with('status', 'A new verification OTP has been sent to your email.');
    }

    /**
     * Resolve the customer whose password reset is in progress from the session.
     */
    protected function resolveResetUser(): ?User
    {
        $userId = session('reset_password_user_id');

        return $userId ? User::find($userId) : null;
    }

    /**
     * Show Forgot Password mobile OTP verification page.
     */
    public function verifyForgotPasswordView()
    {
        $user = $this->resolveResetUser();
        $mobile = session('reset_password_mobile');

        if (! $user || ! $mobile) {
            return redirect()->route('password.request')->with('error', 'Please request a password reset OTP first.');
        }

        $service = app(PasswordResetOtpService::class);
        $otpRecord = $service->latestOtp($mobile);

        $resendSeconds = (int) config('otp.password_reset.resend_seconds', 30);
        $expiresAt = $otpRecord ? $otpRecord->expires_at : now()->addMinutes((int) config('otp.password_reset.expiry_minutes', 5));
        $resendAfter = $otpRecord ? $otpRecord->created_at->addSeconds($resendSeconds) : now();

        return view('customer.auth.verify-forgot-password', [
            'maskedMobile' => MobileOtpService::maskNumber($mobile),
            'user' => $user,
            'expiresAt' => $expiresAt->toIso8601String(),
            'resendAfter' => $resendAfter->toIso8601String(),
        ]);
    }

    /**
     * Process Forgot Password mobile OTP verification.
     */
    public function verifyForgotPassword(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|size:'.(int) config('otp.password_reset.length', 6),
        ]);

        $user = $this->resolveResetUser();
        $mobile = session('reset_password_mobile');

        if (! $user || ! $mobile) {
            return redirect()->route('password.request')->with('error', 'Session expired. Please try again.');
        }

        $service = app(PasswordResetOtpService::class);
        $result = $service->verify($mobile, $request->otp);

        if ($result === 'verified') {
            session(['reset_password_otp_verified' => true]);

            return redirect()->route('customer.reset-password-view');
        }

        $messages = [
            'no_otp' => 'No OTP found. Please request a new one.',
            'expired' => 'This OTP has expired. Please request a new one.',
            'too_many_attempts' => 'Too many incorrect attempts. Please request a new OTP.',
            'invalid' => 'The OTP you entered is incorrect.',
        ];

        return back()->withErrors(['otp' => $messages[$result] ?? 'Invalid or expired OTP. Please try again.']);
    }

    /**
     * Resend Forgot Password mobile OTP.
     */
    public function resendForgotPasswordOtp()
    {
        $user = $this->resolveResetUser();
        $mobile = session('reset_password_mobile');

        if (! $user || ! $mobile) {
            return redirect()->route('password.request')->with('error', 'Session expired.');
        }

        $service = app(PasswordResetOtpService::class);
        $result = $service->generateAndSend($user->phone, $user->email, request()->ip());

        switch ($result['status']) {
            case 'sent':
                return back()->with('status', 'A new password reset OTP has been sent to your mobile number.');

            case 'cooldown':
                return back()->with('error', "Please wait {$result['retry_after']} seconds before requesting a new OTP.");

            case 'rate_limited_mobile':
            case 'rate_limited_ip':
                return back()->with('error', 'Too many OTP requests. Please try again later.');

            case 'send_failed':
            default:
                return back()->with('warning', 'We could not send the OTP right now. Please try again later.');
        }
    }

    /**
     * Show password reset form.
     */
    public function resetPasswordView()
    {
        if (! session('reset_password_otp_verified') || ! session('reset_password_user_id')) {
            return redirect()->route('password.request')->with('error', 'Unauthorized access. Please request an OTP first.');
        }

        $user = $this->resolveResetUser();

        return view('customer.auth.reset-password', ['email' => $user?->email]);
    }

    /**
     * Process password update.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if (! session('reset_password_otp_verified') || ! session('reset_password_user_id')) {
            return redirect()->route('password.request')->with('error', 'Unauthorized access.');
        }

        $user = $this->resolveResetUser();
        if (! $user) {
            return redirect()->route('password.request')->with('error', 'User not found.');
        }

        // Update password
        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        // Consume the OTP so it cannot be reused.
        if ($user->phone) {
            app(PasswordResetOtpService::class)->consume($user->phone);
        }

        // Log activity: Password Reset Completed
        $this->otpService->logOtpActivity('password_reset_completed', $user, 'Customer password reset completed');

        // Clear session keys
        session()->forget(['reset_password_email', 'reset_password_user_id', 'reset_password_mobile', 'reset_password_otp_verified']);

        return redirect()->route('login')->with('status', 'Password updated successfully! Please log in with your new password.');
    }
}
