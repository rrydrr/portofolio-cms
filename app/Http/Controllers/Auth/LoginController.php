<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\TwoFactorChallengeService;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    /**
     * Display the login page (credentials or pending 2FA verification step).
     */
    public function create(
        Request $request,
        TwoFactorChallengeService $twoFactor,
        TurnstileService $turnstile,
    ): Response {
        $challenge = $twoFactor->resolveActiveChallenge($request);

        return Inertia::render('auth/login', [
            'step' => $challenge !== null ? 'two-factor' : 'credentials',
            'twoFactor' => $challenge !== null
                ? $twoFactor->toFrontendPayload($challenge)
                : null,
            'status' => $request->session()->get('status'),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    /**
     * Authenticate credentials and issue an email two-factor verification challenge.
     */
    public function store(LoginRequest $request, TwoFactorChallengeService $twoFactor): RedirectResponse
    {
        $user = $request->authenticateCredentials();

        $twoFactor->issue($user, $request->boolean('remember'), $request);

        return redirect()
            ->route('login')
            ->with('status', 'We sent a 6-digit verification code to your email.');
    }

    /**
     * Log the authenticated user out of the application.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
