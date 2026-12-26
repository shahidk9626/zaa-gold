<?php

namespace App\Http\Controllers\Customer;

use App\Models\CustomerReferral;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class ReferralController extends CustomerBaseController
{
    public function index(): View
    {
        $customerId = $this->customerId();
        $user = Auth::user();

        // Load every customer who registered with this user's referral code,
        // regardless of whether they have completed a booking yet. A
        // CustomerReferral row (cashback detail) only exists once the
        // referred customer's first booking is confirmed, so relying on
        // that table alone hides referrals that haven't converted yet.
        $referrals = User::with(['customerReferral.booking.product'])
            ->where('referred_by_staff_id', $customerId)
            ->latest('created_at')
            ->get();

        // Calculate totals for summary cards
        $totalEarnedCashback = CustomerReferral::where('referrer_id', $customerId)->where('status', 'Completed')->sum('cashback_amount');
        $pendingCashback = CustomerReferral::where('referrer_id', $customerId)->whereIn('status', ['Pending', 'Under Review', 'Approved'])->sum('cashback_amount');

        return view('customer.referrals.index', compact('referrals', 'user', 'totalEarnedCashback', 'pendingCashback'));
    }
}
