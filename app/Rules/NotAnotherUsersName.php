<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

// Nobody can use the username of another user, or the name of an admin.
// Capital letters make no difference: "Admin" is the same as "admin".
class NotAnotherUsersName implements ValidationRule
{
    public function __construct(private ?int $ignoreUserId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = strtolower((string) $value);

        $taken = User::query()
            ->when($this->ignoreUserId, fn ($query, $id) => $query->whereKeyNot($id))
            ->where(function ($query) use ($value) {
                $query->whereRaw('LOWER(username) = ?', [$value])
                    ->orWhere(fn ($admin) => $admin
                        ->where('is_admin', true)
                        ->whereRaw('LOWER(name) = ?', [$value]));
            })
            ->exists();

        if ($taken) {
            $fail('This :attribute is already taken.');
        }
    }
}
