<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(): View
    {
        return view('members.index');
    }

    public function show(Request $request, User $user): View
    {
        $viewer = $request->user();

        // Only approved alumni have public profiles; members can always see their own.
        abort_unless(
            ($user->isApproved() && $user->role !== Role::Admin) || $viewer->is($user) || $viewer->isAdmin(),
            404
        );

        return view('members.show', ['member' => $user, 'viewer' => $viewer]);
    }
}
