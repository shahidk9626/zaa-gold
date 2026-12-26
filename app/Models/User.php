<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use \App\Traits\LogsActivity, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'status',
        'phone',
        'whatsapp_number',
        'referred_by_staff_id',
        'profile_completed',
        'profile_image',
        'verification_status',
        'referral_code',
        'mobile_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mobile_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Whether the user has verified their mobile number via SMS OTP.
     */
    public function hasVerifiedMobile(): bool
    {
        return ! is_null($this->mobile_verified_at);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            if (empty($user->referral_code)) {
                $prefix = 'CUS';
                if ($user->role_id) {
                    $role = Role::find($user->role_id);
                    if ($role && in_array($role->slug, ['super-admin', 'admin', 'staff'], true)) {
                        $prefix = 'STF';
                    }
                }

                $cleanName = preg_replace('/[^A-Za-z]/', '', $user->name);
                preg_match_all('/[BCDFGHJKLMNPQRSTVWXYZbcdfghjklmnpqrstvwxyz]/', $cleanName, $matches);
                $consonants = implode('', $matches[0]);

                $letters = '';
                if (strlen($consonants) >= 2) {
                    $letters = substr($consonants, 0, 2);
                } else {
                    $letters = substr($cleanName, 0, 2);
                }

                if (strlen($letters) < 2) {
                    $letters = str_pad($letters, 2, 'X');
                }

                $letters = strtoupper($letters);

                do {
                    $code = $prefix.$letters.mt_rand(1000, 9999);
                } while (static::where('referral_code', $code)->exists());

                $user->referral_code = $code;
            }
        });
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function staffDetail()
    {
        return $this->hasOne(StaffDetail::class);
    }

    public function staffDocuments()
    {
        return $this->hasMany(StaffDocument::class);
    }

    public function customerDetail()
    {
        return $this->hasOne(CustomerDetail::class);
    }

    public function customerDocuments()
    {
        return $this->hasManyThrough(CustomerDocument::class, CustomerDetail::class, 'user_id', 'customer_detail_id');
    }

    public function referredBy()
    {
        return $this->belongsTo(User::class, 'referred_by_staff_id');
    }

    public function referrals()
    {
        return $this->hasMany(User::class, 'referred_by_staff_id');
    }

    public function customerReferral()
    {
        return $this->hasOne(CustomerReferral::class, 'customer_id');
    }

    public function staffReferrals()
    {
        return $this->hasMany(CustomerReferral::class, 'staff_id');
    }

    public function profileUpdateRequests()
    {
        return $this->hasMany(CustomerProfileUpdateRequest::class, 'customer_id');
    }

    public function hasPendingProfileUpdateRequest(): bool
    {
        return $this->profileUpdateRequests()->where('status', 'Pending')->exists();
    }

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'user_permissions')->withPivot('allowed');
    }

    public function bookings()
    {
        return $this->hasMany(GoldBooking::class, 'customer_id');
    }

    public function customerAddresses()
    {
        return $this->hasMany(CustomerAddress::class, 'customer_id');
    }

    public function isCustomer(): bool
    {
        return $this->role?->slug === 'customer';
    }

    /**
     * Super Admin rule shared with hasPermission(): User ID 1 or the super-admin role.
     */
    public function isSuperAdmin(): bool
    {
        return $this->id === 1 || $this->role?->slug === 'super-admin';
    }

    public function isStaffOrAdmin(): bool
    {
        return in_array($this->role?->slug, ['super-admin', 'admin', 'staff'], true);
    }

    public function getProfileStatusAttribute(): string
    {
        return $this->profile_completed ? 'Complete' : 'Incomplete';
    }

    public function getProfileImageUrlAttribute(): string
    {
        if ($this->profile_image && Storage::disk('public')->exists($this->profile_image)) {
            return storage_url($this->profile_image);
        }

        return asset('assets/images/faces/face1.jpg');
    }
}
