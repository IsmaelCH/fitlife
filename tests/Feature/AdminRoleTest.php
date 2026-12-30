<?php

use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\Eloquent\Model;

test('is_admin cannot be set with mass assignment', function () {
    // Outside production Laravel gives an error, so a developer sees the mistake
    expect(fn () => User::factory()->create()->update(['is_admin' => true]))
        ->toThrow(MassAssignmentException::class);

    // In production Laravel ignores the field
    Model::preventSilentlyDiscardingAttributes(false);

    $user = User::factory()->create();
    $user->update(['is_admin' => true]);

    expect($user->refresh()->is_admin)->toBeFalse();
});

test('a user cannot become admin with the profile form or the register form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profiles.update'), ['is_admin' => 1]);
    expect($user->refresh()->is_admin)->toBeFalse();

    auth()->logout();

    $this->post('/register', [
        'name' => 'Hacker',
        'email' => 'hacker@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'is_admin' => 1,
    ])->assertSessionHasNoErrors();
    expect(User::where('email', 'hacker@example.com')->firstOrFail()->is_admin)->toBeFalse();
});

test('an admin can still create a new admin', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.users.store'), [
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'is_admin' => 1,
        ])->assertSessionHasNoErrors();

    expect(User::where('email', 'second@example.com')->firstOrFail()->is_admin)->toBeTrue();
});
