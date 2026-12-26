<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MobileOtpService;
use App\Services\OtpService;
use App\Services\PasswordResetOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Display the password reset link request view.
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Handle an incoming password reset link request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // The identifier may be an email address or a mobile number.
        $request->validate([
            'email' => ['required', 'string'],
        ]);

        $login = trim((string) $request->input('email'));
        $isEmail = (bool) filter_var($login, FILTER_VALIDATE_EMAIL);

        $user = $isEmail
            ? User::where('email', $login)->first()
            : User::where('phone', MobileOtpService::normalizeMobile($login))->first();

        if ($user && $user->isCustomer()) {
            // Customers reset their password via a mobile SMS OTP (MSG91).
            if (empty($user->phone)) {
                return back()->withInput($request->only('email'))
                    ->withErrors(['email' => 'No mobile number is associated with this account. Please contact support.']);
            }

            $service = app(PasswordResetOtpService::class);
            $result = $service->generateAndSend($user->phone, $user->email, $request->ip());

            app(OtpService::class)
                ->logOtpActivity('password_reset_request', $user, 'Customer password reset OTP requested (mobile)');

            switch ($result['status']) {
                case 'sent':
                    session([
                        'reset_password_user_id' => $user->id,
                        'reset_password_mobile' => MobileOtpService::normalizeMobile($user->phone),
                    ]);
                    session()->forget('reset_password_otp_verified');

                    return redirect()->route('customer.verify-forgot-password-view')
                        ->with('status', 'A password reset OTP has been sent to your registered mobile number.');

                case 'cooldown':
                    // An OTP was already sent very recently; continue to the verify page.
                    session([
                        'reset_password_user_id' => $user->id,
                        'reset_password_mobile' => MobileOtpService::normalizeMobile($user->phone),
                    ]);

                    return redirect()->route('customer.verify-forgot-password-view')
                        ->with('error', "Please wait {$result['retry_after']} seconds before requesting another OTP.");

                case 'rate_limited_mobile':
                case 'rate_limited_ip':
                    return back()->withInput($request->only('email'))
                        ->withErrors(['email' => 'Too many OTP requests. Please try again later.']);

                case 'send_failed':
                default:
                    return back()->withInput($request->only('email'))
                        ->withErrors(['email' => 'We could not send the OTP right now. Please try again shortly.']);
            }
        }

        // Non-customers must use an email address for the standard reset link.
        if (! $isEmail) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('passwords.user')]);
        }

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
