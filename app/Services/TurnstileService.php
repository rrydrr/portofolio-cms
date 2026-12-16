<?php

namespace App\Services;

use App\Enums\TurnstileAction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class TurnstileService
{
    public const string SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public const int MAX_TOKEN_LENGTH = 2048;

    /**
     * @var list<string>
     */
    private const array LOCAL_HOSTNAMES = [
        'localhost',
        '127.0.0.1',
        '::1',
    ];

    /**
     * Return the public Turnstile site key safe for frontend rendering.
     */
    public function siteKey(): ?string
    {
        $siteKey = config('services.turnstile.key');

        if (! is_string($siteKey)) {
            return null;
        }

        $trimmed = trim($siteKey);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Verify a Cloudflare Turnstile token against siteverify, failing closed on any mismatch or error.
     */
    public function verify(?string $token, TurnstileAction $expectedAction, ?string $remoteIp = null): bool
    {
        if (! is_string($token) || trim($token) === '' || strlen($token) > self::MAX_TOKEN_LENGTH) {
            return false;
        }

        $secret = $this->secret();
        $allowedHostnames = $this->allowedHostnames();

        if ($secret === null || $allowedHostnames === []) {
            Log::warning('Turnstile verification failed closed due to missing configuration.', [
                'expected_action' => $expectedAction->value,
                'has_secret' => $secret !== null,
                'allowed_hostnames_count' => count($allowedHostnames),
            ]);

            return false;
        }

        $payload = [
            'secret' => $secret,
            'response' => $token,
        ];

        if (is_string($remoteIp) && trim($remoteIp) !== '') {
            $payload['remoteip'] = trim($remoteIp);
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->post(self::SITEVERIFY_URL, $payload);
        } catch (Throwable $exception) {
            Log::warning('Turnstile siteverify request failed.', [
                'expected_action' => $expectedAction->value,
                'exception' => $exception::class,
            ]);

            return false;
        }

        if (! $response->successful()) {
            Log::warning('Turnstile siteverify returned an unexpected HTTP status.', [
                'expected_action' => $expectedAction->value,
                'status' => $response->status(),
            ]);

            return false;
        }

        $result = $response->json();

        if (! is_array($result)) {
            Log::warning('Turnstile siteverify returned an invalid JSON payload.', [
                'expected_action' => $expectedAction->value,
            ]);

            return false;
        }

        $success = ($result['success'] ?? null) === true;
        $receivedAction = is_string($result['action'] ?? null) ? $result['action'] : null;
        $receivedHostname = is_string($result['hostname'] ?? null)
            ? strtolower(trim($result['hostname']))
            : null;

        if (
            ! $success
            || $receivedAction === null
            || ! hash_equals($expectedAction->value, $receivedAction)
            || $receivedHostname === null
            || ! in_array($receivedHostname, $allowedHostnames, true)
        ) {
            Log::warning('Turnstile verification rejected.', [
                'expected_action' => $expectedAction->value,
                'received_action' => $receivedAction,
                'received_hostname' => $receivedHostname,
                'success' => $success,
                'error_codes' => is_array($result['error-codes'] ?? null) ? $result['error-codes'] : [],
            ]);

            return false;
        }

        return true;
    }

    private function secret(): ?string
    {
        $secret = config('services.turnstile.secret');

        if (! is_string($secret)) {
            return null;
        }

        $trimmed = trim($secret);

        return $trimmed !== '' ? $trimmed : null;
    }

    /**
     * Resolve the normalized allowlist of frontend hostnames for this deployment.
     *
     * @return list<string>
     */
    private function allowedHostnames(): array
    {
        $configured = config('services.turnstile.hostnames', []);

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured)) {
            return [];
        }

        $hostnames = [];

        foreach ($configured as $hostname) {
            if (! is_string($hostname)) {
                continue;
            }

            $normalized = strtolower(trim($hostname));

            if ($normalized === '') {
                continue;
            }

            if (app()->isProduction() && in_array($normalized, self::LOCAL_HOSTNAMES, true)) {
                continue;
            }

            $hostnames[] = $normalized;
        }

        return array_values(array_unique($hostnames));
    }
}
