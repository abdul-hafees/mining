<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;

class TwoFactorToggleController extends Controller
{
    private const ERROR_BAG = 'twoFactorToggle';

    public function store(Request $request, EnableTwoFactorAuthentication $enable): RedirectResponse
    {
        $this->confirmPassword($request, 'enable');

        $user = $request->user();

        if (! $user->hasEnabledTwoFactor()) {
            $enable($user);
        }

        return redirect()->route('profile.show')
            ->with('status', 'Almost done: scan the QR code with your authenticator app and enter the 6-digit code.');
    }

    public function destroy(Request $request, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        $this->confirmPassword($request, 'disable');

        $disable($request->user());

        return redirect()->route('profile.show')
            ->with('status', 'Two-factor authentication has been disabled.');
    }

    private function confirmPassword(Request $request, string $action): void
    {
        $request->session()->flash('two_factor_modal', $action);

        $request->validateWithBag(self::ERROR_BAG, [
            'password' => ['required', 'string', 'current_password:web'],
        ], [
            'password.current_password' => 'The password is incorrect.',
        ]);

        $request->session()->forget('two_factor_modal');

        $request->session()->passwordConfirmed();
    }
}
