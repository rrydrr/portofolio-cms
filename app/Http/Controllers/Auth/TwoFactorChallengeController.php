<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyTwoFactorRequest;
use App\Services\Auth\TwoFactorChallengeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TwoFactorChallengeController extends Controller
{
    /**
     * Verify the submitted email two-factor code and complete sign in.
     */
    public function store(VerifyTwoFactorRequest $request, TwoFactorChallengeService $twoFactor): RedirectResponse
    {
        $verified = $twoFactor->verify(
            $request,
            $request->string('code')->toString(),
        );

        Auth::login($verified->user, $verified->remember);
        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false));
    }

    /**
     * Rotate and resend the email verification code for the pending challenge.
     */
    public function resend(Request $request, TwoFactorChallengeService $twoFactor): RedirectResponse
    {
        $twoFactor->resend($request);

        return redirect()
            ->route('login')
            ->with('status', 'A new verification code has been sent to your email.');
    }

    /**
     * Cancel the active two-factor challenge and return to the credentials step.
     */
    public function destroy(Request $request, TwoFactorChallengeService $twoFactor): RedirectResponse
    {
        $twoFactor->cancel($request);

        return redirect()->route('login');
    }
}
