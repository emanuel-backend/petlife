<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    public function __construct(private readonly Request $request) {}

    public function create(array $input): User
    {
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = mb_strtolower($input['email']);
        }

        $email = $input['email'] ?? '';
        $normalizedEmail = is_string($email) ? $email : '';
        $ipAddress = $this->request->ip() ?? 'unknown';
        $ipRateLimitKey = 'registration:ip:'.$ipAddress;
        $emailRateLimitKey = 'registration:email-ip:'.hash(
            'sha256',
            $normalizedEmail.'|'.$ipAddress,
        );
        $registrationLock = Cache::lock(
            'registration:lock:ip:'.hash('sha256', $ipAddress),
            30,
        );

        if (! $registrationLock->get()) {
            throw new ThrottleRequestsException(
                'Too Many Attempts.',
                null,
                ['Retry-After' => '1'],
            );
        }

        try {
            $isIpRateLimited = RateLimiter::tooManyAttempts($ipRateLimitKey, 10);
            $isEmailRateLimited = RateLimiter::tooManyAttempts($emailRateLimitKey, 5);

            if ($isIpRateLimited || $isEmailRateLimited) {
                $retryAfter = max(
                    1,
                    $isIpRateLimited ? RateLimiter::availableIn($ipRateLimitKey) : 0,
                    $isEmailRateLimited ? RateLimiter::availableIn($emailRateLimitKey) : 0,
                );

                throw new ThrottleRequestsException(
                    'Too Many Attempts.',
                    null,
                    ['Retry-After' => (string) $retryAfter],
                );
            }

            RateLimiter::hit($ipRateLimitKey, 60);
            RateLimiter::hit($emailRateLimitKey, 3600);
        } finally {
            $registrationLock->release();
        }

        $validated = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ])->validate();

        return User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
    }
}
