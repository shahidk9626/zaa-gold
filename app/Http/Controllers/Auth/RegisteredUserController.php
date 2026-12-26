<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Mail\WelcomeCustomerMail;
use App\Models\CustomerDetail;
use App\Models\Role;
use App\Models\User;
use App\Services\SignupOtpService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function __construct(protected SignupOtpService $otp) {}

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * The mobile number must already have been verified via SMS OTP before an
     * account is created. No user record exists until this point.
     *
     * @throws ValidationException
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        // Registration details are validated by RegisterRequest (email and
        // phone uniqueness re-checked here at creation time).

        // 1. Require a verified mobile OTP bound to this session.
        $verifiedMobile = $request->session()->get('signup_verified_mobile');
        $submittedMobile = SignupOtpService::normalizeMobile($request->input('phone'));

        if ($verifiedMobile !== $submittedMobile || ! $this->otp->hasVerifiedOtp($submittedMobile)) {
            throw ValidationException::withMessages([
                'phone' => 'Please verify your mobile number with the OTP before registering.',
            ]);
        }

        // 2. Validate referral code (preserve existing referral business logic).
        $referredById = null;
        if ($request->filled('referral_code')) {
            $refCode = trim($request->referral_code);
            $referrer = User::where('referral_code', $refCode)->first();

            if (! $referrer || $referrer->isStaffOrAdmin()) {
                throw ValidationException::withMessages([
                    'referral_code' => 'Invalid referral code. Please check the code and try again.',
                ]);
            }

            if ($referrer->status !== 'active') {
                throw ValidationException::withMessages([
                    'referral_code' => 'This referral code is no longer active.',
                ]);
            }

            if ($referrer->email === $request->email || $referrer->phone === $request->phone) {
                throw ValidationException::withMessages([
                    'referral_code' => 'You cannot use your own referral code.',
                ]);
            }

            $referredById = $referrer->id;
        }

        $customerRole = Role::where('slug', 'customer')->first();
        $customerRoleId = $customerRole ? $customerRole->id : null;

        // 3. Create the user through the existing registration mechanism.
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'role_id' => $customerRoleId,
            'referred_by_staff_id' => $referredById,
            'status' => 'active',
            'profile_completed' => 0,
            'mobile_verified_at' => now(),
        ]);

        if ($customerRoleId) {
            $slug = Str::slug($user->name.'-'.Str::random(5));
            CustomerDetail::create([
                'user_id' => $user->id,
                'slug' => $slug,
            ]);
        }

        // 4. Consume the OTP (single use) and clear the session binding.
        $this->otp->consume($submittedMobile);
        $request->session()->forget('signup_verified_mobile');

        event(new Registered($user));

        // Preserve existing post-registration welcome notification.
        try {
            $user->load('customerDetail');
            Mail::to($user->email)->send(new WelcomeCustomerMail($user));
        } catch (\Exception $mailEx) {
            Log::error('Customer Welcome Email Failed: '.$mailEx->getMessage());
        }

        // Preserve existing behavior of logging the customer in after signup.
        Auth::login($user);

        return redirect()->route('customer.dashboard')
            ->with('status', 'Mobile number verified and account created successfully! Welcome to AurOnGold.');
    }
}
