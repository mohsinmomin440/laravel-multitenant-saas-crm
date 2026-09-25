<?php

namespace App\Http\Controllers;

use App\Models\Tenant\AuditLog;
use App\Models\Tenant\Lead;
use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Render the executive CRM dashboard.
     */
    public function index(Request $request): Response
    {
        $tenant = app('currentTenant');

        $leads = Lead::with('assignedUser:id,name')->latest()->get();
        $totalPipeline = (float) $leads->sum('estimated_deal_value');
        $activeLeads = $leads->whereNotIn('status', ['won', 'lost'])->count();
        $wonLeads = $leads->where('status', 'won')->count();
        $totalCount = $leads->count();
        $conversionRate = $totalCount > 0 ? round(($wonLeads / $totalCount) * 100, 1) : 0.0;

        $recentLeads = $leads->take(5);

        $recentAudits = AuditLog::with('user:id,name,role')
            ->latest('recorded_at')
            ->take(6)
            ->get();

        $seatLimit = $tenant?->subscription?->seat_limit ?? 5;
        $usersCount = User::count();
        $seatUtilization = $seatLimit > 0 ? round(($usersCount / $seatLimit) * 100) : 0;

        return Inertia::render('Dashboard', [
            'metrics' => [
                'total_pipeline' => $totalPipeline,
                'active_leads' => $activeLeads,
                'won_leads' => $wonLeads,
                'conversion_rate' => $conversionRate,
            ],
            'recentLeads' => $recentLeads,
            'recentAudits' => $recentAudits,
            'seatStats' => [
                'used' => $usersCount,
                'limit' => $seatLimit,
                'percentage' => $seatUtilization,
            ],
        ]);
    }
}
