<?php

use App\Http\Middleware\VerifyPortfolioHmac;
use App\Models\Project;

/**
 * Build valid HMAC headers for a test API request.
 *
 * @return array{X-Timestamp: string, X-Signature: string}
 */
function hmacHeaders(string $uri, string $method = 'GET', ?int $timestamp = null, string $body = ''): array
{
    $ts = $timestamp ?? now()->timestamp;
    $secret = (string) config('services.portfolio_api.hmac_secret');
    $payload = VerifyPortfolioHmac::buildPayload($ts, $method, $uri, $body);

    return [
        'X-Timestamp' => (string) $ts,
        'X-Signature' => hash_hmac('sha256', $payload, $secret),
    ];
}

test('portfolio api rejects requests without hmac headers', function () {
    $this->getJson('/api/v1/projects')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Missing or invalid HMAC authentication headers.');
});

test('portfolio api rejects expired timestamps', function () {
    $expiredTimestamp = now()->subMinutes(10)->timestamp;

    $this->getJson('/api/v1/projects', hmacHeaders('/api/v1/projects', 'GET', $expiredTimestamp))
        ->assertUnauthorized()
        ->assertJsonPath('message', 'HMAC signature has expired.');
});

test('portfolio api rejects invalid or tampered signatures', function () {
    $headers = hmacHeaders('/api/v1/projects');

    $this->getJson('/api/v1/projects?featured=1', $headers)
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Invalid HMAC signature.');
});

test('portfolio api fails closed when hmac secret is not configured', function () {
    config(['services.portfolio_api.hmac_secret' => '']);

    $this->getJson('/api/v1/projects', [
        'X-Timestamp' => (string) now()->timestamp,
        'X-Signature' => 'anything',
    ])->assertServiceUnavailable();
});

test('portfolio api returns ordered published projects with localized content and translations', function () {
    $second = Project::factory()
        ->withTranslations([
            'en' => ['title' => 'Second Project', 'description' => 'Second English description'],
            'id' => ['title' => 'Proyek Kedua', 'description' => 'Deskripsi kedua bahasa Indonesia'],
        ])
        ->create([
            'slug' => 'second-project',
            'sort_order' => 2,
            'is_featured' => false,
            'is_published' => true,
        ]);
    $first = Project::factory()
        ->featured()
        ->withTranslations([
            'en' => [
                'title' => 'First Featured',
                'description' => 'Featured English description',
                'image_alt' => 'English preview',
            ],
            'id' => [
                'title' => 'Unggulan Pertama',
                'description' => 'Deskripsi unggulan Indonesia',
                'image_alt' => 'Pratinjau Indonesia',
            ],
        ])
        ->create([
            'slug' => 'first-featured',
            'sort_order' => 1,
            'is_published' => true,
        ]);
    Project::factory()->draft()->featured()->create([
        'slug' => 'hidden-draft',
        'sort_order' => 0,
    ]);

    $this->getJson('/api/v1/projects', hmacHeaders('/api/v1/projects'))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $first->id)
        ->assertJsonPath('data.0.locale', 'en')
        ->assertJsonPath('data.0.title', 'First Featured')
        ->assertJsonPath('data.0.description', 'Featured English description')
        ->assertJsonPath('data.0.imageAlt', 'English preview')
        ->assertJsonPath('data.0.translations.id.title', 'Unggulan Pertama')
        ->assertJsonPath('data.0.featured', true)
        ->assertJsonPath('data.1.id', $second->id);

    $indonesianUri = '/api/v1/projects?locale=id&featured=1';
    $this->getJson($indonesianUri, hmacHeaders($indonesianUri))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'first-featured')
        ->assertJsonPath('data.0.locale', 'id')
        ->assertJsonPath('data.0.title', 'Unggulan Pertama')
        ->assertJsonPath('data.0.description', 'Deskripsi unggulan Indonesia')
        ->assertJsonPath('data.0.imageAlt', 'Pratinjau Indonesia');

    $this->getJson('/api/v1/projects', [
        ...hmacHeaders('/api/v1/projects'),
        'Accept-Language' => 'id-ID,id;q=0.9,en;q=0.8',
    ])
        ->assertOk()
        ->assertJsonPath('data.0.locale', 'id')
        ->assertJsonPath('data.0.title', 'Unggulan Pertama');
});

test('portfolio api returns a single localized published project by slug and hides drafts', function () {
    $published = Project::factory()
        ->withTranslations([
            'en' => ['title' => 'Public App', 'description' => 'English app summary'],
            'id' => ['title' => 'Aplikasi Publik', 'description' => 'Ringkasan aplikasi Indonesia'],
        ])
        ->create([
            'slug' => 'public-app',
            'is_published' => true,
        ]);
    $draft = Project::factory()->draft()->create([
        'slug' => 'secret-draft',
    ]);

    $publicUri = '/api/v1/projects/'.$published->slug.'?locale=id';
    $this->getJson($publicUri, hmacHeaders($publicUri))
        ->assertOk()
        ->assertJsonPath('data.slug', 'public-app')
        ->assertJsonPath('data.locale', 'id')
        ->assertJsonPath('data.title', 'Aplikasi Publik')
        ->assertJsonPath('data.translations.en.title', 'Public App');

    $draftUri = '/api/v1/projects/'.$draft->slug;
    $this->getJson($draftUri, hmacHeaders($draftUri))
        ->assertNotFound();
});
