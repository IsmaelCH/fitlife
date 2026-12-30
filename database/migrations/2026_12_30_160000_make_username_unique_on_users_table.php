<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The index fails if a username is used twice, so we rename doubles first.
        // An admin keeps the name, otherwise the oldest account keeps it.
        DB::table('users')->where('username', '')->update(['username' => null]);

        $users = DB::table('users')
            ->whereNotNull('username')
            ->orderByDesc('is_admin')
            ->orderBy('id')
            ->get(['id', 'username']);

        $taken = [];

        foreach ($users as $user) {
            $username = $user->username;

            while (isset($taken[strtolower($username)])) {
                $username = mb_substr($username, 0, 230).'-'.$user->id;
            }

            $taken[strtolower($username)] = true;

            if ($username !== $user->username) {
                DB::table('users')->where('id', $user->id)->update(['username' => $username]);
            }
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
        });
    }
};
