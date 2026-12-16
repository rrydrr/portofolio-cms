<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Jobs\Auth\SendPasswordResetLinkJob;
use App\Services\Auth\PasswordResetService;
use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ForgotPasswordController extends Controller
{
    /**
     * Display the forgot password request page.
     */
    public function create(Request $request, TurnstileService $turnstile): Response
    {
        return Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    /**
     * Queue password reset link delivery asynchronously and always return a vague status.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        SendPasswordResetLinkJob::dispatch(
            $request->string('email')->toString(),
        );

        return redirect()
            ->route('password.request')
            ->with('status', PasswordResetService::VAGUE_STATUS_MESSAGE);
    }
}
