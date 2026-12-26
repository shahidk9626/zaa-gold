<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for public customer registration. Shared between the
     * "send OTP" step and the final account-creation step so a user can never
     * obtain an OTP for details that would later fail validation.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::registrationRules();
    }

    /**
     * @return array<string, mixed>
     */
    public static function registrationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class.',email'],
            'phone' => ['required', 'string', 'max:15', 'regex:/^\+?[0-9]{10,14}$/', 'unique:'.User::class.',phone'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'referral_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Please enter a valid mobile number.',
        ];
    }
}
