<?php

namespace App\Http\Controllers;

use App\Models\Tenant\Lead;
use App\Models\Tenant\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LeadController extends Controller
{
    /**
     * Display the CRM Pipeline Kanban Board & Analytics.
     */
    public function index(Request $request): Response
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : null;
        $assignedTo = is_string($request->query('assigned_user_id')) ? trim($request->query('assigned_user_id')) : null;

        $query = Lead::with('assignedUser')->latest();

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($assignedTo) {
            $query->where('assigned_user_id', $assignedTo);
        }

        $allLeads = $query->get();

        // Calculate pipeline metrics
        $totalPipelineValue = (float) $allLeads->sum('estimated_deal_value');
        $activeLeadsCount = $allLeads->whereNotIn('status', ['won', 'lost'])->count();
        $wonLeadsCount = $allLeads->where('status', 'won')->count();
        $totalCount = $allLeads->count();
        $conversionRate = $totalCount > 0 ? round(($wonLeadsCount / $totalCount) * 100, 1) : 0.0;

        // Group leads by stage
        $stages = [
            'new' => 'New Inbound',
            'contacted' => 'Contacted',
            'qualified' => 'Qualified',
            'proposal' => 'Proposal Sent',
            'negotiation' => 'Negotiation',
            'won' => 'Closed Won',
            'lost' => 'Closed Lost',
        ];

        $columns = [];
        foreach ($stages as $key => $title) {
            $leadsInStage = $allLeads->where('status', $key)->values();
            $columns[$key] = [
                'id' => $key,
                'title' => $title,
                'leads' => $leadsInStage,
                'total_value' => (float) $leadsInStage->sum('estimated_deal_value'),
            ];
        }

        $users = User::select('id', 'name', 'email', 'role')->get();

        return Inertia::render('Crm/Pipeline', [
            'columns' => $columns,
            'metrics' => [
                'total_pipeline_value' => $totalPipelineValue,
                'active_leads_count' => $activeLeadsCount,
                'won_leads_count' => $wonLeadsCount,
                'conversion_rate' => $conversionRate,
            ],
            'users' => $users,
            'filters' => [
                'search' => $search ?? '',
                'assigned_user_id' => $assignedTo ?? '',
            ],
        ]);
    }

    /**
     * Store a newly created lead in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:new,contacted,qualified,proposal,negotiation,won,lost'],
            'estimated_deal_value' => ['required', 'numeric', 'min:0'],
            'assigned_user_id' => ['nullable', 'exists:tenant.users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::connection('tenant')->transaction(function () use ($validated, &$lead) {
            $lead = Lead::create($validated);

            AuditLogger::record(
                actionType: 'lead.created',
                targetEntity: 'Lead',
                targetId: $lead->id,
                oldState: null,
                newState: $lead->toArray()
            );
        });

        return back()->with('message', 'Lead created successfully.');
    }

    /**
     * Update the specified lead in storage.
     */
    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'in:new,contacted,qualified,proposal,negotiation,won,lost'],
            'estimated_deal_value' => ['required', 'numeric', 'min:0'],
            'assigned_user_id' => ['nullable', 'exists:tenant.users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::connection('tenant')->transaction(function () use ($lead, $validated) {
            $oldState = $lead->toArray();
            $lead->update($validated);

            AuditLogger::record(
                actionType: 'lead.updated',
                targetEntity: 'Lead',
                targetId: $lead->id,
                oldState: $oldState,
                newState: $lead->fresh()?->toArray() ?? []
            );
        });

        return back()->with('message', 'Lead updated successfully.');
    }

    /**
     * Rapid drag-and-drop Kanban stage transition.
     */
    public function updateStage(Request $request, Lead $lead): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,contacted,qualified,proposal,negotiation,won,lost'],
        ]);

        $oldStatus = $lead->status;
        $newStatus = $validated['status'];

        if ($oldStatus !== $newStatus) {
            DB::connection('tenant')->transaction(function () use ($lead, $oldStatus, $newStatus) {
                $lead->update(['status' => $newStatus]);

                AuditLogger::record(
                    actionType: 'lead.stage_transition',
                    targetEntity: 'Lead',
                    targetId: $lead->id,
                    oldState: ['status' => $oldStatus],
                    newState: ['status' => $newStatus]
                );
            });
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'lead' => $lead->fresh()?->load('assignedUser'),
            ]);
        }

        return back()->with('message', "Lead stage updated to {$newStatus}.");
    }

    /**
     * Remove the specified lead from storage.
     */
    public function destroy(Lead $lead): RedirectResponse
    {
        /** @var User|null $user */
        $user = auth()->user();

        if (!$user || !$user->canDeleteLeads()) {
            abort(403, 'You do not have permission to delete leads.');
        }

        DB::connection('tenant')->transaction(function () use ($lead) {
            $oldState = $lead->toArray();
            $lead->delete();

            AuditLogger::record(
                actionType: 'lead.deleted',
                targetEntity: 'Lead',
                targetId: $lead->id,
                oldState: $oldState,
                newState: null
            );
        });

        return back()->with('message', 'Lead deleted successfully.');
    }
}
