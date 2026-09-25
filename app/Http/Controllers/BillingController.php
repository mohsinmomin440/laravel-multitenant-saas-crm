<?php

namespace App\Http\Controllers;

use App\Models\Tenant\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillingController extends Controller
{
    /**
     * Display current subscription and tier management hub.
     */
    public function index(): Response
    {
        $tenant = app('currentTenant');
        $subscription = $tenant?->subscription;
        $seatsCount = User::count();

        $tiers = [
            [
                'id' => 'starter',
                'name' => 'Starter',
                'price' => '$49',
                'period' => 'month',
                'seats' => 5,
                'features' => [
                    'Up to 5 team seats',
                    'Single pipeline workflow',
                    'Basic audit history (30 days)',
                    'Standard email support',
                ],
            ],
            [
                'id' => 'professional',
                'name' => 'Professional',
                'price' => '$149',
                'period' => 'month',
                'popular' => true,
                'seats' => 20,
                'features' => [
                    'Up to 20 team seats',
                    'Multiple pipeline workflows',
                    'Full immutable audit explorer',
                    'TOTP 2FA multi-factor protection',
                    'REST API token keys access',
                    'Priority 24/7 SLA support',
                ],
            ],
            [
                'id' => 'enterprise',
                'name' => 'Enterprise',
                'price' => '$399',
                'period' => 'month',
                'seats' => 100,
                'features' => [
                    'Up to 100 team seats (custom available)',
                    'Dedicated database instance replication',
                    'Custom RBAC permission matrix',
                    'Advanced SIEM log export',
                    'Dedicated account engineer',
                    'Custom contract & SLA guarantees',
                ],
            ],
        ];

        return Inertia::render('Billing/Index', [
            'subscription' => $subscription,
            'seatsCount' => $seatsCount,
            'tiers' => $tiers,
        ]);
    }

    /**
     * Switch or upgrade subscription plan tier.
     */
    public function switchPlan(Request $request): RedirectResponse
    {
        $tenant = app('currentTenant');
        /** @var User|null $user */
        $user = auth()->user();

        if (!$tenant || !$user || !$user->canManageBilling()) {
            abort(403, 'Only the organization owner can manage subscription plans.');
        }

        $validated = $request->validate([
            'plan_tier' => ['required', 'in:starter,professional,enterprise'],
        ]);

        $seatsMap = [
            'starter' => 5,
            'professional' => 20,
            'enterprise' => 100,
        ];

        $subscription = $tenant->subscription;
        $oldTier = $subscription->plan_tier;
        $newTier = $validated['plan_tier'];

        $subscription->update([
            'plan_tier' => $newTier,
            'seat_limit' => $seatsMap[$newTier],
            'renews_at' => now()->addMonth(),
        ]);

        AuditLogger::record(
            actionType: 'billing.plan_changed',
            targetEntity: 'Subscription',
            targetId: $subscription->id,
            oldState: ['plan_tier' => $oldTier],
            newState: ['plan_tier' => $newTier, 'seat_limit' => $seatsMap[$newTier]]
        );

        return back()->with('message', "Successfully updated subscription to {$newTier} tier.");
    }
}
