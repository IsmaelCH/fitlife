<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;

test('admin seeder uses the configured password', function () {
    config(['app.admin_password' => 'configured-password']);

    $this->seed(AdminUserSeeder::class);

    $admin = User::where('username', 'admin')->firstOrFail();

    expect($admin->is_admin)->toBeTrue();
    expect(Hash::check('configured-password', $admin->password))->toBeTrue();
});

test('admin seeder stops when no password is configured', function () {
    config(['app.admin_password' => null]);

    expect(fn () => $this->seed(AdminUserSeeder::class))
        ->toThrow(RuntimeException::class, 'ADMIN_PASSWORD is missing in .env');

    expect(User::count())->toBe(0);
});
