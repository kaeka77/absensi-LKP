<?php

namespace App\Support;

use App\Models\User;
use Closure;
use Illuminate\Validation\Rule;

class AccountRules
{
    public static function identity(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
        ];
    }

    public static function password(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable', 'bail', 'string', 'min:8', 'max:72',
            function (string $attribute, string $value, Closure $fail) {
                if (strlen($value) > 72) {
                    $fail('Kata sandi terlalu panjang. Gunakan lebih sedikit karakter.');
                }
            },
        ];
    }
}
