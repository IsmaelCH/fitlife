<?php

use App\Models\User;

test('profile edit page is displayed', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profiles.edit'))
        ->assertOk();
});

test('visitors cannot open or change a profile', function () {
    $this->get(route('profiles.edit'))->assertRedirect(route('login'));
    $this->post(route('profiles.update'), ['username' => 'visitor'])->assertRedirect(route('login'));
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profiles.update'), [
            'username' => 'hassan',
            'birthday' => '2000-01-31',
            'bio' => 'I like running.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profiles.show', $user));

    $user->refresh();

    expect($user->username)->toBe('hassan')
        ->and($user->birthday->format('Y-m-d'))->toBe('2000-01-31')
        ->and($user->bio)->toBe('I like running.');
});

test('a user can save the profile without changing the username', function () {
    $user = User::factory()->create(['username' => 'hassan']);

    $this->actingAs($user)
        ->post(route('profiles.update'), ['username' => 'hassan', 'bio' => 'New bio'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->bio)->toBe('New bio');
});

test('more than one user can have no username', function () {
    User::factory()->create(['username' => null]);
    $user = User::factory()->create(['username' => 'hassan']);

    $this->actingAs($user)
        ->post(route('profiles.update'), ['username' => ''])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->username)->toBeNull();
});
