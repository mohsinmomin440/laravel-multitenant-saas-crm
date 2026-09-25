<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Tenant\Lead;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeadApiController extends Controller
{
    /**
     * List all leads for the authenticated tenant.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $query = Lead::with('assignedUser:id,name,email')->latest();

        if ($status) {
            $query->where('status', $status);
        }

        $leads = $query->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $leads,
        ]);
    }

    /**
     * Store a new lead via API.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', 'in:new,contacted,qualified,proposal,negotiation,won,lost'],
            'estimated_deal_value' => ['nullable', 'numeric', 'min:0'],
            'assigned_user_id' => ['nullable', 'exists:tenant.users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $lead = DB::connection('tenant')->transaction(function () use ($validated, $request) {
            $lead = Lead::create($validated);

            AuditLogger::record(
                actionType: 'api.lead_created',
                targetEntity: 'Lead',
                targetId: $lead->id,
                oldState: null,
                newState: $lead->toArray(),
                userId: $request->user()?->id
            );

            return $lead;
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Lead created successfully',
            'data' => $lead,
        ], 201);
    }

    /**
     * Show a single lead.
     */
    public function show(Lead $lead): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $lead->load('assignedUser'),
        ]);
    }

    /**
     * Update lead details via API.
     */
    public function update(Request $request, Lead $lead): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['sometimes', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'in:new,contacted,qualified,proposal,negotiation,won,lost'],
            'estimated_deal_value' => ['sometimes', 'numeric', 'min:0'],
            'assigned_user_id' => ['nullable', 'exists:tenant.users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::connection('tenant')->transaction(function () use ($lead, $validated, $request) {
            $oldState = $lead->toArray();
            $lead->update($validated);

            AuditLogger::record(
                actionType: 'api.lead_updated',
                targetEntity: 'Lead',
                targetId: $lead->id,
                oldState: $oldState,
                newState: $lead->fresh()->toArray(),
                userId: $request->user()?->id
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Lead updated successfully',
            'data' => $lead->fresh(),
        ]);
    }

    /**
     * Delete lead via API.
     */
    public function destroy(Request $request, Lead $lead): JsonResponse
    {
        DB::connection('tenant')->transaction(function () use ($lead, $request) {
            $oldState = $lead->toArray();
            $lead->delete();

            AuditLogger::record(
                actionType: 'api.lead_deleted',
                targetEntity: 'Lead',
                targetId: $lead->id,
                oldState: $oldState,
                newState: null,
                userId: $request->user()?->id
            );
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Lead deleted successfully',
        ]);
    }
}
