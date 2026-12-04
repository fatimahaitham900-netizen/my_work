<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthenticateUserAction
{
    /**
     * Validate credentials, verify account activity, and regenerate session.
     *
     * @throws ValidationException
     */
    public function execute(LoginRequest $request): void
    {
        $request->ensureIsNotRateLimited();

        $loginInput = trim($request->string('email')->value());
        $password = $request->string('password')->value();

        $candidates = User::query()
            ->where(function ($query) use ($loginInput): void {
                $query->where('email', $loginInput)
                    ->orWhere('name', $loginInput);
            })
            ->orderBy('id')
            ->get();

        $matchedUser = $candidates->first(
            static fn (User $candidate): bool => Hash::check($password, (string) $candidate->password),
        );

        if ($matchedUser === null) {
            $firstInactive = $candidates->first(static fn (User $candidate): bool => ! $candidate->is_active);
            if ($firstInactive !== null && $candidates->every(static fn (User $c): bool => ! $c->is_active)) {
                RateLimiter::hit($request->throttleKey());

                throw ValidationException::withMessages([
                    'email' => trans('auth.inactive'),
                ]);
            }

            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        if (! $matchedUser->is_active) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.inactive'),
            ]);
        }

        Auth::login($matchedUser, $request->boolean('remember'));

        RateLimiter::clear($request->throttleKey());
        $request->session()->regenerate();
    }
}
