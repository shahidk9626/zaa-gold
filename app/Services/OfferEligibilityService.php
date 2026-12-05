<?php

namespace App\Services;

use App\Models\Offer;
use App\Models\EmiPlan;
use App\Models\User;
use App\Models\Product;

class OfferEligibilityService
{
    protected OfferCalculationService $calculationService;

    public function __construct(OfferCalculationService $calculationService)
    {
        $this->calculationService = $calculationService;
    }

    /**
     * Get all active eligible offers mapped to a plan, filtered by customer when provided.
     *
     * General offers (no customer assignments) are always included.
     * Customer-specific offers are included only when the given customer is assigned.
     *
     * @param EmiPlan $plan
     * @param User|null $customer  The authenticated customer; null returns only general offers
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEligibleOffersForPlan(EmiPlan $plan, ?User $customer = null)
    {
        $offers = $plan->offers()
            ->active()
            ->with('customers:id')
            ->orderBy('priority', 'desc')
            ->get();

        return $offers->filter(function (Offer $offer) use ($customer) {
            $customerIds = $offer->customers->pluck('id');

            // General offer: no customer assignments → visible to all
            if ($customerIds->isEmpty()) {
                return true;
            }

            // Customer-specific offer: visible only to assigned customer
            return $customer !== null && $customerIds->contains($customer->id);
        })->values();
    }

    /**
     * Check if a specific offer is eligible for a plan and optionally for a customer.
     *
     * @param Offer $offer
     * @param EmiPlan $plan
     * @param User|null $customer
     * @param Product|null $product
     * @return bool
     */
    public function isOfferEligible(Offer $offer, EmiPlan $plan, ?User $customer = null, ?Product $product = null): bool
    {
        // 1. Basic Active state check
        $now = now();
        if ($offer->status !== 'Active') {
            return false;
        }

        if ($offer->start_date && $offer->start_date->gt($now)) {
            return false;
        }

        if ($offer->end_date && $offer->end_date->lt($now)) {
            return false;
        }

        // 2. Plan mapping check
        $isMapped = $offer->emiPlans()->where('emi_plans.id', $plan->id)->exists();
        if (!$isMapped) {
            return false;
        }

        // 3. Customer eligibility check
        $assignedCustomerIds = $offer->customers()->pluck('users.id');
        if ($assignedCustomerIds->isNotEmpty()) {
            if ($customer === null || !$assignedCustomerIds->contains($customer->id)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Validate offer rules for a booking/calculation, including customer eligibility.
     *
     * @param Offer $offer
     * @param EmiPlan $plan
     * @param float $grandTotal
     * @param User|null $customer
     * @return string|null Error message, or null if valid
     */
    public function validateOfferForBooking(Offer $offer, EmiPlan $plan, float $grandTotal, ?User $customer = null): ?string
    {
        if (!$this->isOfferEligible($offer, $plan, $customer)) {
            // Check whether the failure was specifically due to customer restriction
            $assignedCustomerIds = $offer->customers()->pluck('users.id');
            if ($assignedCustomerIds->isNotEmpty()) {
                return 'This offer is not available for your account.';
            }
            return 'The selected offer is not active or not applicable to this EMI Plan.';
        }

        try {
            $strategy = $this->calculationService->getStrategy($offer->offer_type);
            return $strategy->validate($offer, $plan, $grandTotal);
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }
}
