<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Tenant\User;
use App\Services\AuditLogger;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TwoFactorAuthController extends Controller
{
    public function __construct(
        protected TwoFactorService $twoFactorService
    ) {}

    /**
     * Show the MFA verification prompt.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        if (!$request->session()->get('auth.mfa_pending', false)) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Auth/TwoFactorVerify', [
            'status' => session('status'),
        ]);
    }

    /**
     * Verify the one-time passcode.
     */
    public function verify(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$this->twoFactorService->verifyCode($user->totp_secret, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'The provided two-factor authentication code is invalid or has expired.',
            ]);
        }

        // Lift the pending lock
        $request->session()->forget('auth.mfa_pending');
        $request->session()->regenerate();

        AuditLogger::record(
            actionType: 'user.mfa_verified',
            targetEntity: 'User',
            targetId: $user->id,
            oldState: null,
            newState: ['mfa_verified' => true],
            userId: $user->id
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => 'Two-factor authentication verified successfully.']);
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Generate a new 2FA secret and QR code for enrollment.
     */
    public function setup(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $tenant = app('currentTenant');

        $company = $tenant ? $tenant->name : 'ApexCRM';
        $secret = $this->twoFactorService->generateSecret();
        $qrCode = $this->twoFactorService->getQrCodeDataUri($company, $user->email, $secret);

        // Store secret temporarily in session until confirmed
        $request->session()->put('pending_totp_secret', $secret);

        return response()->json([
            'secret' => $secret,
            'qr_code' => $qrCode,
        ]);
    }

    /**
     * Confirm and activate 2FA on the user's account.
     */
    public function enable(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        /** @var User $user */
        $user = Auth::user();
        $secret = $request->session()->get('pending_totp_secret');

        if (!$secret || !$this->twoFactorService->verifyCode($secret, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => 'Invalid confirmation code. Please scan the QR code and try again.',
            ]);
        }

        $user->update([
            'totp_secret' => $secret,
            'totp_enabled' => true,
        ]);

        $request->session()->forget('pending_totp_secret');

        AuditLogger::record(
            actionType: 'user.mfa_enabled',
            targetEntity: 'User',
            targetId: $user->id,
            oldState: ['totp_enabled' => false],
            newState: ['totp_enabled' => true],
            userId: $user->id
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => '2FA has been successfully enabled.']);
        }

        return back()->with('status', 'Two-factor authentication has been enabled.');
    }

    /**
     * Disable 2FA on the account.
     */
    public function disable(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        $user->update([
            'totp_secret' => null,
            'totp_enabled' => false,
        ]);

        AuditLogger::record(
            actionType: 'user.mfa_disabled',
            targetEntity: 'User',
            targetId: $user->id,
            oldState: ['totp_enabled' => true],
            newState: ['totp_enabled' => false],
            userId: $user->id
        );

        if ($request->wantsJson()) {
            return response()->json(['message' => '2FA has been disabled.']);
        }

        return back()->with('status', 'Two-factor authentication has been disabled.');
    }
}
