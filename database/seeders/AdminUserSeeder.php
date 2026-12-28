<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('app.admin_password');

        if (empty($password)) {
            throw new \RuntimeException('ADMIN_PASSWORD is missing in .env');
        }

        User::updateOrCreate(
            ['email' => 'admin@ehb.be'],
            [
                'name' => 'Administrator',
                'username' => 'admin',
                'is_admin' => true,
                'password' => bcrypt($password),
            ]
        );
    }
}
