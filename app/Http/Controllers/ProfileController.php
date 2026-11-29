<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'graduation_year' => ['required', 'integer', 'between:1980,'.(now()->year + 7)],
            'major' => ['required', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'phone' => ['nullable', 'string', 'max:30'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
            'open_to_mentoring' => ['boolean'],
            'privacy' => ['array'],
            'privacy.*' => ['boolean'],
        ]);

        $data['open_to_mentoring'] = $request->boolean('open_to_mentoring');
        $data['privacy'] = collect(User::PRIVACY_DEFAULTS)
            ->map(fn ($default, $field) => (bool) ($request->input("privacy.{$field}", false)))
            ->all();
        $data['bio'] = isset($data['bio']) ? strip_tags($data['bio']) : null;

        $emailChanged = $data['email'] !== $user->email;
        $user->fill($data);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Profile saved.');
    }
}
