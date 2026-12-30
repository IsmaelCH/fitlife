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

        $admin = User::firstOrNew(['email' => 'admin@ehb.be']);
        $admin->fill([
            'name' => 'Administrator',
            'username' => 'admin',
            'password' => bcrypt($password),
        ]);

        // is_admin is not in $fillable, so we set it separately
        $admin->is_admin = true;
        $admin->save();
    }
}
