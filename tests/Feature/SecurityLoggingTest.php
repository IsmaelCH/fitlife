<?php

use App\Models\User;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    $this->logFile = storage_path('logs/security-test-'.uniqid().'.log');

    config(['logging.channels.security' => ['driver' => 'single', 'path' => $this->logFile]]);
    Log::forgetChannel('security');

    $this->readLog = fn () => is_file($this->logFile) ? file_get_contents($this->logFile) : '';
});

afterEach(function () {
    if (is_file($this->logFile)) {
        unlink($this->logFile);
    }
});

test('a failed login is logged once, without the password', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'my-wrong-password']);

    $log = ($this->readLog)();
    expect(substr_count($log, 'Failed login'))->toBe(1)
        ->and($log)->toContain($user->email)->toContain('127.0.0.1')
        ->and($log)->not->toContain('my-wrong-password');
});

test('a blocked login is logged', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $i) {
        $this->post('/login', ['email' => $user->email, 'password' => 'my-wrong-password']);
    }

    $log = ($this->readLog)();
    expect(substr_count($log, 'Failed login'))->toBe(5)
        ->and(substr_count($log, 'Blocked login'))->toBe(1)
        ->and($log)->not->toContain('my-wrong-password');
});

test('a correct login is not logged as a problem', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    expect(($this->readLog)())->toBe('');
});

test('a change of the admin role is logged with who did it', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.users.toggleAdmin', $user));

    expect($user->refresh()->is_admin)->toBeTrue()
        ->and(($this->readLog)())->toContain('Admin role changed')
        ->toContain('"by_user_id":'.$admin->id)
        ->toContain('"user_id":'.$user->id)
        ->toContain('"is_admin":true');
});

test('a new user is only logged when he is admin', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $new = ['name' => 'New', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'];

    $this->actingAs($admin)->post(route('admin.users.store'), $new + ['email' => 'user@example.com']);
    expect(($this->readLog)())->toBe('');

    $this->actingAs($admin)->post(route('admin.users.store'), $new + ['email' => 'admin2@example.com', 'is_admin' => 1]);
    expect(($this->readLog)())->toContain('admin2@example.com')->not->toContain('secret-password');
});

test('a normal user cannot change roles', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('admin.users.toggleAdmin', $user))->assertForbidden();

    expect($user->refresh()->is_admin)->toBeFalse()
        ->and(($this->readLog)())->toBe('');
});
