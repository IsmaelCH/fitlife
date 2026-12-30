<?php

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->admin = User::factory()->create([
        'name' => 'Administrator',
        'username' => 'admin',
        'is_admin' => true,
    ]);
});

test('a user cannot take the username or the name of the admin', function (string $username) {
    $user = User::factory()->create(['username' => 'hassan']);

    $this->actingAs($user)
        ->post(route('profiles.update'), ['username' => $username])
        ->assertSessionHasErrors('username');

    expect($user->refresh()->username)->toBe('hassan');
})->with(['admin', 'Admin', ' admin ', 'administrator']);

test('a new user cannot register with the username or the name of the admin', function (string $name) {
    $this->post('/register', [
        'name' => $name,
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('name');

    expect(User::where('email', 'new@example.com')->exists())->toBeFalse();
})->with(['admin', 'Administrator']);

test('two normal users can have the same real name', function () {
    User::factory()->create(['name' => 'Jan Peeters']);

    $this->post('/register', [
        'name' => 'Jan Peeters',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();
});

test('the database refuses the same username twice', function () {
    User::factory()->create(['username' => 'admin']);
})->throws(UniqueConstraintViolationException::class);

test('the migration renames double usernames and the admin keeps the name', function () {
    $migration = require database_path('migrations/2026_12_30_160000_make_username_unique_on_users_table.php');
    $migration->down();

    $first = User::factory()->create(['username' => 'hassan']);
    $second = User::factory()->create(['username' => 'Hassan']);
    $fake = User::factory()->create(['username' => 'admin']);
    // Here the normal user is older than the admin, but the admin keeps the name
    $realAdmin = User::factory()->create(['username' => 'wail', 'is_admin' => true]);
    $oldWail = $first->replicate()->fill(['username' => 'wail', 'email' => 'wail@example.com']);
    $oldWail->id = 1000;
    $oldWail->save();
    DB::table('users')->where('id', $realAdmin->id)->update(['id' => 2000]);

    $migration->up();

    expect(DB::table('users')->orderBy('id')->pluck('username', 'id')->all())->toBe([
        $this->admin->id => 'admin',
        $first->id => 'hassan',
        $second->id => 'Hassan-'.$second->id,
        $fake->id => 'admin-'.$fake->id,
        1000 => 'wail-1000',
        2000 => 'wail',
    ]);
});
