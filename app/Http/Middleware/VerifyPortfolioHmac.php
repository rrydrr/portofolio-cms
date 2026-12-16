<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyPortfolioHmac
{
    /**
     * Verify the incoming request's HMAC-SHA256 signature and timestamp window.
     *
     * Signed payload format:
     * "{timestamp}\n{METHOD}\n{requestUri}\n{sha256(body)}"
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('services.portfolio_api.hmac_secret');

        if (! is_string($secret) || $secret === '') {
            return response()->json([
                'message' => 'API authentication is not configured.',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        $timestampHeader = $request->header('X-Timestamp');
        $signatureHeader = $request->header('X-Signature');

        if (
            ! is_string($timestampHeader) ||
            ! is_string($signatureHeader) ||
            $timestampHeader === '' ||
            $signatureHeader === '' ||
            ! ctype_digit($timestampHeader)
        ) {
            return response()->json([
                'message' => 'Missing or invalid HMAC authentication headers.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $timestamp = (int) $timestampHeader;
        $configuredTtl = config('services.portfolio_api.signature_ttl_seconds', 300);
        $ttl = is_numeric($configuredTtl) ? max(1, (int) $configuredTtl) : 300;

        if (abs(time() - $timestamp) > $ttl) {
            return response()->json([
                'message' => 'HMAC signature has expired.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $providedSignature = strtolower(trim($signatureHeader));
        if (str_starts_with($providedSignature, 'sha256=')) {
            $providedSignature = substr($providedSignature, 7);
        }

        $body = in_array(strtoupper($request->method()), ['GET', 'HEAD'], true)
            ? ''
            : $request->getContent();

        $payload = self::buildPayload(
            $timestamp,
            $request->method(),
            $request->getRequestUri(),
            $body,
        );

        $expectedSignature = hash_hmac('sha256', $payload, $secret);

        if (! hash_equals($expectedSignature, $providedSignature)) {
            return response()->json([
                'message' => 'Invalid HMAC signature.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }

    /**
     * Build the canonical string signed by HMAC-SHA256.
     */
    public static function buildPayload(
        int $timestamp,
        string $method,
        string $requestUri,
        string $body = '',
    ): string {
        $bodyHash = hash('sha256', $body);

        return "{$timestamp}\n".strtoupper($method)."\n{$requestUri}\n{$bodyHash}";
    }
}
