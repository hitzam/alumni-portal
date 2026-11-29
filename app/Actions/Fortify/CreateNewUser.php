<?php

namespace App\Actions\Fortify;

use App\Enums\Role;
use App\Models\User;
use App\Notifications\NewRegistration;
use App\Support\Html;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user. New accounts start as
     * "pending" and can't use member areas until an admin approves them.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $input['username'] = strtolower(trim($input['username'] ?? ''));

        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:/^'.Html::USERNAME_PATTERN.'$/', Rule::unique(User::class)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'role' => ['required', Rule::in([Role::Student->value, Role::Alumni->value])],
            'student_id' => ['nullable', 'string', 'max:30'],
            'graduation_year' => ['required', 'integer', 'between:1980,'.(now()->year + 7)],
            'major' => ['required', 'string', 'max:100'],
            'password' => $this->passwordRules(),
        ], [
            'username.regex' => 'Use 3–30 letters, numbers, dots or underscores.',
        ])->validate();

        $user = User::create([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'role' => $input['role'],
            'student_id' => $input['student_id'] ?? null,
            'graduation_year' => $input['graduation_year'],
            'major' => $input['major'],
            'password' => $input['password'],
        ]);

        Notification::send(
            User::query()->where('role', Role::Admin)->get(),
            new NewRegistration($user)
        );

        return $user;
    }
}
