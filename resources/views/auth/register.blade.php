<x-guest-layout>
    <div class="mb-4 text-center">
        <h4 class="font-weight-bold text-white mb-2">Create an Account</h4>
        <p class="text-muted">Fill in the details below to register on AurOnGold</p>
    </div>

    <form method="POST" action="{{ route('register') }}" id="register-form">
        @csrf

        <!-- Name -->
        <div class="form-group mb-3">
            <label for="name">Full Name</label>
            <input id="name" type="text" name="name"
                   class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name') }}" required autofocus autocomplete="name"
                   placeholder="customer" />
            <span class="invalid-feedback d-none" role="alert" data-error-for="name"></span>
            @error('name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Email Address -->
        <div class="form-group mb-3">
            <label for="email">Email Address</label>
            <input id="email" type="email" name="email"
                   class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required autocomplete="username"
                   placeholder="name@example.com" />
            <span class="invalid-feedback d-none" role="alert" data-error-for="email"></span>
            @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Mobile Number -->
        <div class="form-group mb-3">
            <label for="phone">Mobile Number</label>
            <input id="phone" type="text" name="phone"
                   class="form-control @error('phone') is-invalid @enderror"
                   value="{{ old('phone') }}" required autocomplete="tel"
                   placeholder="Enter your mobile number" />
            <span class="invalid-feedback d-none" role="alert" data-error-for="phone"></span>
            @error('phone')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
            <small id="mobile-verified-badge" class="text-success font-weight-bold d-none mt-1">
                <i class="mdi mdi-check-circle"></i> Mobile number verified
            </small>
        </div>

        <!-- Password -->
        <div class="form-group mb-3">
            <label for="password">Password</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   required autocomplete="new-password"
                   placeholder="Create a strong password" />
            <span class="invalid-feedback d-none" role="alert" data-error-for="password"></span>
            @error('password')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Confirm Password -->
        <div class="form-group mb-3">
            <label for="password_confirmation">Confirm Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   class="form-control @error('password_confirmation') is-invalid @enderror"
                   required autocomplete="new-password"
                   placeholder="Confirm your password" />
            @error('password_confirmation')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- Referral Code -->
        <div class="form-group mb-4">
            <label for="referral_code">Referral Code <span class="text-muted" style="font-size: 0.85rem;">(Optional)</span></label>
            <input id="referral_code" type="text" name="referral_code"
                   class="form-control @error('referral_code') is-invalid @enderror"
                   value="{{ old('referral_code') }}"
                   placeholder="Enter referral code" />
            @error('referral_code')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <!-- OTP Verification Section (revealed after clicking Register Account) -->
        <div id="otp-section" class="form-group mb-4 d-none"
             style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); border-radius: 0.5rem; padding: 1rem;">
            <p class="text-muted mb-2" style="font-size: 0.9rem;">
                We’ve sent a 6-digit OTP to your mobile number <strong id="otp-target-mobile"></strong>.
            </p>
            <div id="otp-feedback" class="small mb-2"></div>

            <label for="otp">Enter 6-Digit OTP</label>
            <div class="d-flex" style="gap: 0.5rem;">
                <input id="otp" type="text" inputmode="numeric"
                       class="form-control text-center font-weight-bold"
                       autocomplete="one-time-code" placeholder="000000" maxlength="6"
                       style="font-size: 1.25rem; letter-spacing: 4px;" />
                <button type="button" id="verify-otp-btn"
                        class="btn btn-primary font-weight-bold flex-shrink-0"
                        style="border-radius: 0.375rem; white-space: nowrap;">
                    Verify
                </button>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <small class="text-warning font-weight-bold" id="otp-expiry-timer"></small>
                <span>
                    <button type="button" id="resend-otp-btn"
                            class="btn btn-link text-link font-weight-bold p-0 align-baseline"
                            style="text-decoration: none; font-size: 0.85rem;" disabled>
                        Resend OTP
                    </button>
                    <span id="resend-timer" class="text-muted ml-1" style="font-size: 0.85rem;"></span>
                </span>
            </div>

            <div class="mt-2">
                <button type="button" id="change-mobile-btn"
                        class="btn btn-link text-muted p-0 align-baseline"
                        style="text-decoration: none; font-size: 0.85rem;">
                    Change details
                </button>
            </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" id="register-btn" class="btn btn-primary btn-block py-3 font-weight-bold" style="border-radius: 0.375rem; font-size: 1rem;">
            Register Account
        </button>

        <!-- Login Link -->
        <p class="text-center text-muted mt-4 mb-0" style="font-size: 0.9rem;">
            Already have an account?
            <a href="{{ route('login') }}" class="text-link font-weight-bold">Login</a>
        </p>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('register-form');
            const token = form.querySelector('input[name=_token]').value;

            const fields = ['name', 'email', 'phone', 'password', 'password_confirmation', 'referral_code']
                .map(function (id) { return document.getElementById(id); });
            const phoneInput = document.getElementById('phone');
            const otpSection = document.getElementById('otp-section');
            const otpInput = document.getElementById('otp');
            const verifyBtn = document.getElementById('verify-otp-btn');
            const resendBtn = document.getElementById('resend-otp-btn');
            const changeBtn = document.getElementById('change-mobile-btn');
            const feedback = document.getElementById('otp-feedback');
            const verifiedBadge = document.getElementById('mobile-verified-badge');
            const registerBtn = document.getElementById('register-btn');
            const otpTargetMobile = document.getElementById('otp-target-mobile');
            const expiryTimerEl = document.getElementById('otp-expiry-timer');
            const resendTimerEl = document.getElementById('resend-timer');

            let expiryInterval = null;
            let resendInterval = null;
            let otpSent = false;
            let mobileVerified = false;

            const routes = {
                send: "{{ route('register.send-otp') }}",
                resend: "{{ route('register.resend-otp') }}",
                verify: "{{ route('register.verify-otp') }}",
            };

            function clearFieldErrors() {
                document.querySelectorAll('[data-error-for]').forEach(function (el) {
                    el.textContent = '';
                    el.classList.add('d-none');
                });
            }

            function showFieldErrors(errors) {
                clearFieldErrors();
                Object.keys(errors).forEach(function (field) {
                    const el = document.querySelector('[data-error-for="' + field + '"]');
                    if (el) {
                        el.innerHTML = '<strong>' + errors[field][0] + '</strong>';
                        el.classList.remove('d-none');
                    }
                });
            }

            function setFeedback(message, type) {
                feedback.textContent = message || '';
                feedback.style.color = type === 'success' ? '#34d399' : '#f87171';
            }

            function post(url, data) {
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify(data),
                }).then(function (res) {
                    return res.json().then(function (body) {
                        return { ok: res.ok, status: res.status, body: body };
                    });
                });
            }

            function collectForm() {
                return {
                    name: document.getElementById('name').value,
                    email: document.getElementById('email').value,
                    phone: phoneInput.value,
                    password: document.getElementById('password').value,
                    password_confirmation: document.getElementById('password_confirmation').value,
                    referral_code: document.getElementById('referral_code').value,
                };
            }

            function lockFields(locked) {
                fields.forEach(function (el) {
                    if (!el) return;
                    if (locked) {
                        el.setAttribute('readonly', 'readonly');
                    } else {
                        el.removeAttribute('readonly');
                    }
                });
            }

            function startExpiryCountdown(seconds) {
                if (expiryInterval) clearInterval(expiryInterval);
                let remaining = seconds;
                function tick() {
                    if (remaining <= 0) {
                        expiryTimerEl.textContent = 'OTP expired. Please resend.';
                        clearInterval(expiryInterval);
                        return;
                    }
                    const m = Math.floor(remaining / 60);
                    const s = remaining % 60;
                    expiryTimerEl.textContent = 'Expires in ' + m + ':' + (s < 10 ? '0' : '') + s;
                    remaining -= 1;
                }
                tick();
                expiryInterval = setInterval(tick, 1000);
            }

            function startResendCountdown(seconds) {
                if (resendInterval) clearInterval(resendInterval);
                let remaining = seconds;
                resendBtn.disabled = true;
                function tick() {
                    if (remaining <= 0) {
                        resendBtn.disabled = false;
                        resendTimerEl.textContent = '';
                        clearInterval(resendInterval);
                        return;
                    }
                    resendTimerEl.textContent = '(' + remaining + 's)';
                    remaining -= 1;
                }
                tick();
                resendInterval = setInterval(tick, 1000);
            }

            function revealOtpSection(body) {
                otpSent = true;
                otpSection.classList.remove('d-none');
                otpTargetMobile.textContent = phoneInput.value;
                lockFields(true);
                registerBtn.disabled = true;
                registerBtn.textContent = 'Verify OTP to continue';
                otpInput.focus();
                startExpiryCountdown(body.expires_in || 300);
                startResendCountdown(body.resend_seconds || 30);
            }

            function resetToForm() {
                otpSent = false;
                mobileVerified = false;
                verifiedBadge.classList.add('d-none');
                otpSection.classList.add('d-none');
                otpInput.value = '';
                lockFields(false);
                registerBtn.disabled = false;
                registerBtn.textContent = 'Register Account';
                setFeedback('', '');
                if (expiryInterval) clearInterval(expiryInterval);
                if (resendInterval) clearInterval(resendInterval);
            }

            function sendOtp(isResend) {
                registerBtn.disabled = true;
                if (!isResend) {
                    registerBtn.textContent = 'Sending OTP…';
                }
                const url = isResend ? routes.resend : routes.send;
                const data = isResend ? { phone: phoneInput.value } : collectForm();

                post(url, data).then(function (resp) {
                    if (resp.ok && resp.body.success) {
                        clearFieldErrors();
                        revealOtpSection(resp.body);
                        setFeedback(resp.body.message || 'OTP sent.', 'success');
                    } else if (resp.status === 422 && resp.body.errors) {
                        showFieldErrors(resp.body.errors);
                        if (!isResend) {
                            registerBtn.disabled = false;
                            registerBtn.textContent = 'Register Account';
                        } else {
                            setFeedback(resp.body.errors.phone ? resp.body.errors.phone[0] : 'Please check the form.', 'error');
                        }
                    } else {
                        setFeedback(resp.body.message || 'Could not send OTP.', 'error');
                        if (isResend) {
                            startResendCountdown(resp.body.retry_after || 30);
                        } else {
                            registerBtn.disabled = false;
                            registerBtn.textContent = 'Register Account';
                        }
                    }
                }).catch(function () {
                    setFeedback('Network error. Please try again.', 'error');
                    if (!isResend) {
                        registerBtn.disabled = false;
                        registerBtn.textContent = 'Register Account';
                    }
                });
            }

            function verifyOtp() {
                verifyBtn.disabled = true;
                post(routes.verify, { phone: phoneInput.value, otp: otpInput.value }).then(function (resp) {
                    verifyBtn.disabled = false;
                    if (resp.ok && resp.body.success) {
                        mobileVerified = true;
                        verifiedBadge.classList.remove('d-none');
                        setFeedback('Mobile verified. Creating your account…', 'success');
                        if (expiryInterval) clearInterval(expiryInterval);
                        if (resendInterval) clearInterval(resendInterval);
                        // Complete registration by submitting the form for real.
                        form.submit();
                    } else {
                        const msg = (resp.body.errors && resp.body.errors.otp)
                            ? resp.body.errors.otp[0]
                            : (resp.body.message || 'Verification failed.');
                        setFeedback(msg, 'error');
                    }
                }).catch(function () {
                    verifyBtn.disabled = false;
                    setFeedback('Network error. Please try again.', 'error');
                });
            }

            verifyBtn.addEventListener('click', verifyOtp);
            resendBtn.addEventListener('click', function () { sendOtp(true); });
            changeBtn.addEventListener('click', resetToForm);

            otpInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); verifyOtp(); }
            });

            // Clicking "Register Account":
            //  - first click sends the OTP (after validating all fields)
            //  - the real form submit only proceeds once the mobile is verified
            form.addEventListener('submit', function (e) {
                if (mobileVerified) {
                    return; // allow the genuine POST /register that creates the account
                }
                e.preventDefault();
                if (!otpSent) {
                    sendOtp(false);
                } else {
                    otpInput.focus();
                    setFeedback('Please enter the OTP sent to your mobile number.', 'error');
                }
            });
        });
    </script>
</x-guest-layout>
