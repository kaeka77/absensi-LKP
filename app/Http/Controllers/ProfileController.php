<?php

namespace App\Http\Controllers;

use App\Support\AccountRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $student = $request->user();

        return view('profile', [
            'student' => $student,
            'courses' => $student->courses()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $student = $request->user();
        $data = $request->validateWithBag('profile', AccountRules::identity($student));

        if ($student->email !== $data['email']) {
            $student->email_verified_at = null;
        }

        $student->fill($data)->save();

        return back()->with('success', 'Profil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('credentials', [
            'current_password' => ['required', 'string', 'max:255', 'current_password'],
            'password' => AccountRules::password(),
        ]);

        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
        $request->session()->regenerate();

        return back()->with('success', 'Kata sandi diperbarui.');
    }
}
