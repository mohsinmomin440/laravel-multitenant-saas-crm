<?php

namespace App\Http\Controllers;

use App\Models\Tenant\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    /**
     * Display team members and RBAC role matrix.
     */
    public function index(): Response
    {
        $tenant = app('currentTenant');
        $users = User::latest()->get();
        $seatLimit = $tenant?->subscription?->seat_limit ?? 5;
        $seatsUsed = $users->count();

        return Inertia::render('Team/Index', [
            'users' => $users,
            'seatLimit' => $seatLimit,
            'seatsUsed' => $seatsUsed,
            'availableSeats' => max(0, $seatLimit - $seatsUsed),
        ]);
    }

    /**
     * Invite/create a new member within seat limits.
     */
    public function store(Request $request): RedirectResponse
    {
        $tenant = app('currentTenant');
        $seatLimit = $tenant?->subscription?->seat_limit ?? 5;
        $currentCount = User::count();

        if ($currentCount >= $seatLimit) {
            return back()->withErrors([
                'email' => "Seat limit reached ({$currentCount}/{$seatLimit}). Please upgrade your subscription to add more team members.",
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('tenant.users', 'email')],
            'role' => ['required', 'in:admin,manager,member'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        DB::connection('tenant')->transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'totp_enabled' => false,
            ]);

            AuditLogger::record(
                actionType: 'user.created',
                targetEntity: 'User',
                targetId: $user->id,
                oldState: null,
                newState: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                ]
            );
        });

        return back()->with('message', 'Team member invited successfully.');
    }

    /**
     * Update member role.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        if ($user->isOwner()) {
            return back()->withErrors(['role' => 'The tenant owner role cannot be altered.']);
        }

        $validated = $request->validate([
            'role' => ['required', 'in:admin,manager,member'],
        ]);

        $oldRole = $user->role;
        $user->update(['role' => $validated['role']]);

        AuditLogger::record(
            actionType: 'user.role_changed',
            targetEntity: 'User',
            targetId: $user->id,
            oldState: ['role' => $oldRole],
            newState: ['role' => $user->role]
        );

        return back()->with('message', "Role updated to {$validated['role']}.");
    }

    /**
     * Delete a member.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->isOwner()) {
            return back()->withErrors(['error' => 'The tenant owner cannot be deleted.']);
        }

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'You cannot remove your own account from here.']);
        }

        DB::connection('tenant')->transaction(function () use ($user) {
            $oldData = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role];
            $user->delete();

            AuditLogger::record(
                actionType: 'user.deleted',
                targetEntity: 'User',
                targetId: $user->id,
                oldState: $oldData,
                newState: null
            );
        });

        return back()->with('message', 'Team member removed.');
    }
}
