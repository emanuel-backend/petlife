<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

it('registers a user, hashes the password, sends verification and allows limited access', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'PetLife Member',
        'email' => 'MEMBER@EXAMPLE.COM',
        'password' => 'Strong-password-123',
        'password_confirmation' => 'Strong-password-123',
    ])->assertRedirect('/dashboard');

    $user = User::where('email', 'member@example.com')->firstOrFail();

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('users', [
        'email' => 'member@example.com',
        'email_verified_at' => null,
    ]);
    expect(Hash::check('Strong-password-123', $user->password))->toBeTrue();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get('/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.email_verified_at', null)
            ->missing('auth.user.password'));
});

it('rejects duplicate email addresses during registration', function () {
    User::factory()->create(['email' => 'member@example.com']);

    $this->post('/register', [
        'name' => 'Another Member',
        'email' => 'MEMBER@EXAMPLE.COM',
        'password' => 'Strong-password-123',
        'password_confirmation' => 'Strong-password-123',
    ])->assertSessionHasErrors('email');

    expect(User::where('email', 'member@example.com')->count())->toBe(1);
});

it('throttles registration attempts by IP and normalized email', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post('/register', [
            'name' => 'PetLife Member',
            'email' => 'MEMBER@EXAMPLE.COM',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
    }

    $emailLimitResponse = $this->post('/register', [
        'name' => 'PetLife Member',
        'email' => 'member@example.com',
        'password' => 'short',
        'password_confirmation' => 'different',
    ]);

    $emailLimitResponse->assertTooManyRequests()->assertHeader('Retry-After');
    $emailRetryAfter = $emailLimitResponse->headers->get('Retry-After');
    expect($emailRetryAfter)->toBeNumeric();
    expect((int) $emailRetryAfter)->toBeGreaterThan(0);

    foreach (range(1, 5) as $attempt) {
        $this->post('/register', [
            'name' => 'PetLife Member',
            'email' => "member{$attempt}@example.com",
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
    }

    $ipLimitResponse = $this->post('/register', [
        'name' => 'PetLife Member',
        'email' => 'another@example.com',
        'password' => 'short',
        'password_confirmation' => 'different',
    ]);

    $ipLimitResponse->assertTooManyRequests()->assertHeader('Retry-After');
    $ipRetryAfter = $ipLimitResponse->headers->get('Retry-After');
    expect($ipRetryAfter)->toBeNumeric();
    expect((int) $ipRetryAfter)->toBeGreaterThan(0);

    $this->assertDatabaseCount('users', 0);
});

it('rejects registration while another request holds the limiter lock', function () {
    $lock = Cache::lock('registration:lock:ip:'.hash('sha256', '127.0.0.1'), 30);
    expect($lock->get())->toBeTrue();

    try {
        $response = $this->post('/register', [
            'name' => 'PetLife Member',
            'email' => 'member@example.com',
            'password' => 'Strong-password-123',
            'password_confirmation' => 'Strong-password-123',
        ]);

        $response->assertTooManyRequests()->assertHeader('Retry-After');
        $retryAfter = $response->headers->get('Retry-After');
        expect($retryAfter)->toBeNumeric();
        expect((int) $retryAfter)->toBeGreaterThan(0);
        $this->assertDatabaseCount('users', 0);
    } finally {
        $lock->release();
    }
});

it('allows registration after limiter lock contention has ended', function () {
    Notification::fake();
    $lock = Cache::lock('registration:lock:ip:'.hash('sha256', '127.0.0.1'), 30);
    expect($lock->get())->toBeTrue();

    try {
        $this->post('/register', [
            'name' => 'PetLife Member',
            'email' => 'member@example.com',
            'password' => 'Strong-password-123',
            'password_confirmation' => 'Strong-password-123',
        ])->assertTooManyRequests();
    } finally {
        $lock->release();
    }

    $this->post('/register', [
        'name' => 'PetLife Member',
        'email' => 'member@example.com',
        'password' => 'Strong-password-123',
        'password_confirmation' => 'Strong-password-123',
    ])->assertRedirect('/dashboard');

    $this->assertDatabaseHas('users', ['email' => 'member@example.com']);
});

it('authenticates valid credentials and rejects invalid credentials', function () {
    $user = User::factory()->unverified()->create([
        'email' => 'member@example.com',
        'password' => 'Strong-password-123',
    ]);

    $this->post('/login', [
        'email' => 'MEMBER@example.com',
        'password' => 'Strong-password-123',
    ])->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);
    $this->get('/dashboard')->assertOk();

    auth()->logout();

    $this->post('/login', [
        'email' => 'member@example.com',
        'password' => 'incorrect-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('throttles repeated failed login attempts', function () {
    $email = 'blocked@example.com';
    RateLimiter::clear(mb_strtolower($email).'|127.0.0.1');

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', [
            'email' => $email,
            'password' => 'incorrect-password',
        ]);
    }

    $this->postJson('/login', [
        'email' => $email,
        'password' => 'incorrect-password',
    ])->assertStatus(429)->assertJsonValidationErrors('email');
});

it('logs out and protects authenticated pages', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get('/profile')->assertOk();

    $this->post('/logout')->assertRedirect('/');

    $this->assertGuest();
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/profile')->assertRedirect('/login');
});

it('sends a password reset link and changes the password with its token', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'member@example.com']);

    $this->post('/forgot-password', [
        'email' => $user->email,
    ])->assertSessionHas('status');

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    expect($token)->not->toBeNull();

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ResetPassword')
            ->where('email', $user->email)
            ->missing('password'));

    $this->post('/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'New-strong-password-123',
        'password_confirmation' => 'New-strong-password-123',
    ])->assertSessionHas('status');

    expect(Hash::check('New-strong-password-123', $user->fresh()->password))->toBeTrue();
});

it('verifies a signed email address without requiring verification to access the dashboard', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $this->get('/email/verify')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/VerifyEmail'));

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(30),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->get($verificationUrl)->assertRedirect(route('dashboard', ['verified' => 1]));

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->get('/dashboard')->assertOk();
});

it('resends email verification instructions', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $this->post('/email/verification-notification')
        ->assertSessionHas('status', 'verification-link-sent');

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('updates profile details and requires verification again after changing email', function () {
    Notification::fake();
    $user = User::factory()->create([
        'email' => 'member@example.com',
        'name' => 'PetLife Member',
    ]);
    $this->actingAs($user);

    $this->put('/profile', [
        'name' => 'New Name',
        'email' => 'NEW-MEMBER@EXAMPLE.COM',
    ])->assertRedirect('/profile');

    $user->refresh();
    expect($user->name)->toBe('New Name')
        ->and($user->email)->toBe('new-member@example.com')
        ->and($user->email_verified_at)->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get('/profile')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Profile/Edit')
            ->where('user.email', 'new-member@example.com')
            ->missing('user.password'));
});

it('rejects profile updates using another account email', function () {
    User::factory()->create(['email' => 'taken@example.com']);
    $user = User::factory()->create(['email' => 'member@example.com']);
    $this->actingAs($user);

    $this->put('/profile', [
        'name' => 'Member',
        'email' => 'TAKEN@EXAMPLE.COM',
    ])->assertSessionHasErrors('email');

    expect($user->fresh()->email)->toBe('member@example.com');
});
