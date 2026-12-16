<?php

use App\Http\Middleware\VerifyPortfolioHmac;
use App\Services\PortfolioRevalidationService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

test('revalidation service is a no-op when webhook config is missing', function () {
    Http::fake();

    config()->set('services.portfolio_webhook.url', null);
    config()->set('services.portfolio_webhook.secret', null);

    $service = app(PortfolioRevalidationService::class);

    expect($service->revalidateProjects('project.updated', 'demo-project'))->toBeFalse();

    Http::assertNothingSent();
});

test('revalidation service sends a properly HMAC-signed webhook POST request', function () {
    Http::fake([
        'https://portfolio.example.test/api/webhooks/revalidate' => Http::response(['revalidated' => true], 200),
    ]);

    $secret = 'test-webhook-secret-key-for-revalidation';
    config()->set('services.portfolio_webhook.url', 'https://portfolio.example.test/api/webhooks/revalidate');
    config()->set('services.portfolio_webhook.secret', $secret);
    config()->set('services.portfolio_webhook.timeout_seconds', 3);

    $service = app(PortfolioRevalidationService::class);

    expect($service->revalidateProjects('project.updated', 'new-slug', 'old-slug'))->toBeTrue();

    Http::assertSent(function (Request $request) use ($secret): bool {
        $timestamp = $request->header('X-Timestamp')[0] ?? '';
        $signature = $request->header('X-Signature')[0] ?? '';
        $body = $request->body();

        if (! ctype_digit($timestamp) || $signature === '') {
            return false;
        }

        $expectedPayload = VerifyPortfolioHmac::buildPayload(
            (int) $timestamp,
            'POST',
            '/api/webhooks/revalidate',
            $body,
        );
        $expectedSignature = hash_hmac('sha256', $expectedPayload, $secret);

        $decoded = json_decode($body, true);

        return $request->method() === 'POST'
            && $request->url() === 'https://portfolio.example.test/api/webhooks/revalidate'
            && hash_equals($expectedSignature, $signature)
            && is_array($decoded)
            && ($decoded['event'] ?? null) === 'project.updated'
            && ($decoded['slug'] ?? null) === 'new-slug'
            && ($decoded['previousSlug'] ?? null) === 'old-slug';
    });
});

test('revalidation service handles failed webhook responses gracefully without throwing', function () {
    Http::fake([
        'https://portfolio.example.test/api/webhooks/revalidate' => Http::response(['error' => 'Unauthorized.'], 401),
    ]);

    config()->set('services.portfolio_webhook.url', 'https://portfolio.example.test/api/webhooks/revalidate');
    config()->set('services.portfolio_webhook.secret', 'test-webhook-secret');

    $service = app(PortfolioRevalidationService::class);

    expect($service->revalidateProjects('project.deleted', 'demo-project'))->toBeFalse();
});
