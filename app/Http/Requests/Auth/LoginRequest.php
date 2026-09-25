<?php

namespace App\Http\Requests\Auth;

use App\Models\Tenant\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials with account lockout and audit protection.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $email = $this->string('email')->lower()->value();
        $user = User::where('email', $email)->first();

        // 1. Check if user account is locked
        if ($user && $user->isLocked()) {
            AuditLogger::record(
                actionType: 'user.login_blocked_locked',
                targetEntity: 'User',
                targetId: $user->id,
                oldState: null,
                newState: ['locked_until' => $user->locked_until?->toIso8601String()],
                userId: $user->id
            );

            throw ValidationException::withMessages([
                'email' => 'This account has been temporarily locked due to excessive failed attempts. Please retry later.',
            ]);
        }

        // 2. Attempt authentication
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            if ($user) {
                $attempts = $user->recordFailedLogin();

                if ($attempts >= 5) {
                    AuditLogger::record(
                        actionType: 'user.lockout_triggered',
                        targetEntity: 'User',
                        targetId: $user->id,
                        oldState: ['failed_login_attempts' => $attempts - 1],
                        newState: ['failed_login_attempts' => $attempts, 'locked_until' => $user->locked_until?->toIso8601String()],
                        userId: $user->id
                    );
                } else {
                    AuditLogger::record(
                        actionType: 'user.login_failed',
                        targetEntity: 'User',
                        targetId: $user->id,
                        oldState: null,
                        newState: ['attempt' => $attempts],
                        userId: $user->id
                    );
                }
            }

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // 3. Clear rate limit and reset user lockouts
        RateLimiter::clear($this->throttleKey());

        /** @var User $authenticatedUser */
        $authenticatedUser = Auth::user();
        $authenticatedUser->resetFailedLogins();

        AuditLogger::record(
            actionType: 'user.login_success',
            targetEntity: 'User',
            targetId: $authenticatedUser->id,
            oldState: null,
            newState: ['last_login_at' => now()->toIso8601String()],
            userId: $authenticatedUser->id
        );
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
