<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    /**
     * Display the authenticated user's change password page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/password', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the authenticated user's password and revoke other active sessions.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            abort(403);
        }

        $configuredTable = config('session.table');
        $sessionTable = is_string($configuredTable) ? $configuredTable : 'sessions';
        $currentSessionId = $request->session()->getId();

        DB::transaction(function () use ($user, $request, $sessionTable, $currentSessionId): void {
            $user->forceFill([
                'password' => $request->string('password')->toString(),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table($sessionTable)
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        });

        $request->session()->regenerate();

        return redirect()
            ->route('settings.password.edit')
            ->with('status', 'Your password has been updated.');
    }
}
