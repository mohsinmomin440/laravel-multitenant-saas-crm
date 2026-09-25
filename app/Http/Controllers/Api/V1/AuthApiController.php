<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Tenant\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    public function __construct(
        protected TwoFactorService $twoFactorService
    ) {}

    /**
     * Issue Sanctum Bearer Token for mobile/API clients.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'totp_code' => ['nullable', 'string', 'size:6'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            if ($user) {
                $user->recordFailedLogin();
            }

            return response()->json([
                'status' => 'error',
                'message' => 'The provided credentials do not match our records.',
            ], 401);
        }

        if ($user->isLocked()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Account is temporarily locked due to excessive failed attempts.',
            ], 423);
        }

        // Verify 2FA if enabled on user account
        if ($user->totp_enabled) {
            $code = $request->input('totp_code');
            if (!$code || !$this->twoFactorService->verifyCode($user->totp_secret, $code)) {
                return response()->json([
                    'status' => 'mfa_required',
                    'message' => 'Two-factor authentication code is required or invalid.',
                ], 403);
            }
        }

        $user->resetFailedLogins();

        $deviceName = $request->input('device_name', 'Mobile App Client');
        $token = $user->createToken($deviceName)->plainTextToken;

        AuditLogger::record(
            actionType: 'api.token_issued',
            targetEntity: 'User',
            targetId: $user->id,
            oldState: null,
            newState: ['device' => $deviceName],
            userId: $user->id
        );

        return response()->json([
            'status' => 'success',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    /**
     * Revoke current token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Token revoked successfully.',
        ]);
    }
}
