<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /**
     * Display the single-administrator account settings and workspace configuration summary.
     */
    public function index(Request $request): View
    {
        /** @var User $admin */
        $admin = $request->user();

        return view('settings.index', [
            'admin' => $admin,
            'systemSummary' => [
                'app_name' => (string) config('app.name', 'Stockify'),
                'environment' => (string) config('app.env', 'local'),
                'timezone' => (string) config('app.timezone', 'UTC'),
                'database_driver' => (string) config('database.default', 'mysql'),
                'session_driver' => (string) config('session.driver', 'database'),
                'session_lifetime' => (int) config('session.lifetime', 120),
                'default_low_stock_threshold' => Product::DEFAULT_LOW_STOCK_THRESHOLD,
            ],
        ]);
    }

    /**
     * Update the authenticated administrator's display name and email address.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'email' => is_string($request->input('email')) ? mb_strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
        ], [
            'name.required' => 'The administrator name is required.',
            'email.required' => 'The administrator email address is required.',
            'email.email' => 'Please enter a valid email address.',
            'email.unique' => 'That email address is already in use.',
        ]);

        $admin->forceFill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ])->save();

        return redirect()
            ->route('settings.index')
            ->with('status', 'Administrator profile updated successfully.');
    }

    /**
     * Rotate the authenticated administrator's password after verifying the current password.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Please enter your current password.',
            'current_password.current_password' => 'The current password you entered is incorrect.',
            'password.required' => 'Please enter a new password.',
            'password.min' => 'The new password must be at least 8 characters.',
            'password.confirmed' => 'The new password confirmation does not match.',
        ]);

        $admin->forceFill([
            'password' => $validated['password'],
        ])->save();

        $request->session()->regenerate();

        return redirect()
            ->route('settings.index')
            ->with('status', 'Administrator password updated successfully.');
    }
}
