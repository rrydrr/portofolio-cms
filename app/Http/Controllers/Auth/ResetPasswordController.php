<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ResetPasswordController extends Controller
{
    /**
     * Display the reset password page for a one-time token link.
     */
    public function create(Request $request, string $token, PasswordResetService $passwordReset): Response
    {
        $user = $passwordReset->resolveValidTokenUser($token);

        $response = Inertia::render('auth/reset-password', [
            'token' => $user !== null ? $token : null,
            'isValid' => $user !== null,
            'maskedEmail' => $user !== null
                ? $passwordReset->maskEmail($user->email)
                : null,
        ])->toResponse($request);

        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    /**
     * Reset the user's password, revoke all active sessions & 2FA challenges, and redirect to login.
     */
    public function store(ResetPasswordRequest $request, PasswordResetService $passwordReset): RedirectResponse
    {
        $passwordReset->resetPassword(
            plainToken: $request->string('token')->toString(),
            newPassword: $request->string('password')->toString(),
            ipAddress: $request->ip(),
        );

        $request->session()->regenerate();

        return redirect()
            ->route('login')
            ->with('status', 'Your password has been reset. Please sign in with your new password.');
    }
}
