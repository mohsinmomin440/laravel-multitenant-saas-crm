<?php

namespace App\Http\Controllers;

use App\Models\Tenant\AuditLog;
use App\Models\Tenant\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    /**
     * Display the immutable security and activity audit trail.
     */
    public function index(Request $request): Response
    {
        $entity = $request->query('entity');
        $action = $request->query('action_type');
        $userId = $request->query('user_id');

        $query = AuditLog::with('user:id,name,email,role')->latest('recorded_at');

        if ($entity) {
            $query->where('target_entity', $entity);
        }

        if ($action) {
            $query->where('action_type', 'like', "%{$action}%");
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $logs = $query->paginate(25)->withQueryString();

        // Get filter options and summary counts
        $entities = AuditLog::select('target_entity')->distinct()->pluck('target_entity');
        $actionTypes = AuditLog::select('action_type')->distinct()->pluck('action_type');
        $users = User::select('id', 'name', 'email')->get();

        $stats = [
            'total_events' => AuditLog::count(),
            'security_events' => AuditLog::where('action_type', 'like', 'user.%')->count(),
            'crm_events' => AuditLog::where('action_type', 'like', 'lead.%')->count(),
        ];

        return Inertia::render('AuditLogs/Index', [
            'logs' => $logs,
            'filters' => [
                'entity' => $entity ?? '',
                'action_type' => $action ?? '',
                'user_id' => $userId ?? '',
            ],
            'filterOptions' => [
                'entities' => $entities,
                'action_types' => $actionTypes,
                'users' => $users,
            ],
            'stats' => $stats,
        ]);
    }
}
