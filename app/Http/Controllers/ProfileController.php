<?php

namespace App\Http\Controllers;

use App\Support\MediaStore;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    /**
     * Render authenticated user's profile & password settings.
     */
    public function show(): View
    {
        $profile = auth()->user()->load('projects', 'authorizedSites');

        return view('profile.index', [
            'profile' => $profile,
        ]);
    }

    /**
     * Update the authenticated user's own profile (self-scoped).
     */
    public function update(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            $data = [
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
            ];

            $avatar = MediaStore::avatarDataUri($request->file('avatar'));
            if ($avatar !== null) {
                $data['avatar'] = $avatar;
            }

            $request->user()->update($data);

            return redirect()
                ->route('profile.show')
                ->with('success', 'Your profile details have been updated.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Update the authenticated user's own password.
     */
    public function password(Request $request): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        try {
            $user->update(['password' => $validated['password']]);

            return redirect()
                ->route('profile.show')
                ->with('success', 'Your password has been updated successfully.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }
}
