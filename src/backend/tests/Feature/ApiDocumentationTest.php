<?php

namespace Tests\Feature;

use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    // Scramble lit les tables pour déduire les types des modèles
    use RefreshDatabase;

    public function test_authentication_routes_are_documented(): void
    {
        $document = app(Generator::class)(Scramble::getGeneratorConfig(Scramble::DEFAULT_API));

        $responses = fn (string $method, string $path) => array_keys($document['paths'][$path][$method]['responses']);

        $this->assertEqualsCanonicalizing([200, 401, 403, 422, 429], $responses('post', '/auth/login'));
        $this->assertEqualsCanonicalizing([200, 401], $responses('get', '/auth/me'));
        $this->assertEqualsCanonicalizing([204, 401, 422], $responses('put', '/auth/password'));
        $this->assertEqualsCanonicalizing([204, 401], $responses('post', '/auth/logout'));

        $this->assertArrayNotHasKey('/documentation', $document['paths']);

        // Jeton Bearer exigé partout, sauf sur les routes publiques
        $this->assertSame('bearer', $document['components']['securitySchemes']['http']['scheme']);
        $this->assertNotEmpty($document['security']);
        $this->assertSame([], $document['paths']['/auth/login']['post']['security']);
        $this->assertArrayNotHasKey('security', $document['paths']['/auth/me']['get']);
    }

    public function test_every_documented_type_is_known(): void
    {
        $this->artisan('scramble:analyze', ['--fail-on-unknown' => true])->assertSuccessful();
    }

    public function test_les_erreurs_sont_documentees_sans_message(): void
    {
        $document = app(Generator::class)(Scramble::getGeneratorConfig(Scramble::DEFAULT_API));

        $this->assertStringNotContainsString('"message"', json_encode($document));
    }

    public function test_documentation_is_only_available_locally(): void
    {
        $this->get('/api/documentation')->assertForbidden();
        $this->get('/api/docs.json')->assertForbidden();

        $this->app['env'] = 'local';

        $this->get('/api/documentation')->assertOk();
        $this->get('/api/docs.json')->assertOk();
    }
}
