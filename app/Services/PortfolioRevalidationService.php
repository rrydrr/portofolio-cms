<?php

namespace App\Services;

use App\Http\Middleware\VerifyPortfolioHmac;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PortfolioRevalidationService
{
    /**
     * Notify the portfolio frontend to revalidate cached project data via signed HMAC webhook.
     */
    public function revalidateProjects(
        string $event,
        ?string $slug = null,
        ?string $previousSlug = null,
    ): bool {
        $url = config('services.portfolio_webhook.url');
        $secret = config('services.portfolio_webhook.secret');

        if (! is_string($url) || trim($url) === '' || ! is_string($secret) || trim($secret) === '') {
            return false;
        }

        $url = trim($url);
        $secret = trim($secret);

        $parsed = parse_url($url);
        if (! is_array($parsed) || ! isset($parsed['scheme'], $parsed['host'])) {
            Log::warning('Portfolio revalidation webhook URL is invalid.');

            return false;
        }

        $scheme = strtolower($parsed['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            Log::warning('Portfolio revalidation webhook uses an unsupported scheme.');

            return false;
        }

        if (app()->isProduction() && $scheme !== 'https') {
            Log::warning('Refusing non-HTTPS portfolio revalidation webhook in production.');

            return false;
        }

        if (isset($parsed['user']) || isset($parsed['pass'])) {
            Log::warning('Refusing portfolio revalidation webhook URL with embedded credentials.');

            return false;
        }

        $path = $parsed['path'] ?? '/';
        $requestUri = $path.(isset($parsed['query']) && $parsed['query'] !== '' ? '?'.$parsed['query'] : '');

        try {
            $body = json_encode([
                'event' => $event,
                'slug' => $slug,
                'previousSlug' => $previousSlug,
            ], JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return false;
        }

        $timestamp = time();
        $canonicalPayload = VerifyPortfolioHmac::buildPayload($timestamp, 'POST', $requestUri, $body);
        $signature = hash_hmac('sha256', $canonicalPayload, $secret);

        $configuredTimeout = config('services.portfolio_webhook.timeout_seconds', 3);
        $timeoutSeconds = is_numeric($configuredTimeout) ? max(1, min(10, (int) $configuredTimeout)) : 3;

        try {
            $response = Http::timeout($timeoutSeconds)
                ->connectTimeout(min(2, $timeoutSeconds))
                ->withoutRedirecting()
                ->acceptJson()
                ->withHeaders([
                    'X-Timestamp' => (string) $timestamp,
                    'X-Signature' => $signature,
                ])
                ->withBody($body, 'application/json')
                ->post($url);

            if (! $response->successful()) {
                Log::warning('Portfolio revalidation webhook failed.', [
                    'event' => $event,
                    'status' => $response->status(),
                ]);

                return false;
            }

            return true;
        } catch (Throwable $exception) {
            Log::warning('Portfolio revalidation webhook request errored.', [
                'event' => $event,
                'exception' => $exception::class,
            ]);

            return false;
        }
    }
}
