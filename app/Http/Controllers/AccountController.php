<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function pending(Request $request): View|RedirectResponse
    {
        if ($request->user()->isApproved()) {
            return redirect()->route('home');
        }

        return view('account.pending', ['user' => $request->user()]);
    }
}
