<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\ViteManifestNotFoundException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use RuntimeException;
use Tests\TestCase;

class Release340Test extends TestCase
{
    public function test_missing_page_renders_the_branded_404(): void
    {
        $response = $this->get('/phase-10-missing-page')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Beranda');

        $this->assertCleanErrorPage($response->getContent(), 404);
    }

    public function test_expired_form_renders_the_branded_419(): void
    {
        config(['session.driver' => 'array']);
        $this->app->bind(ValidateCsrfToken::class, static fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
        Route::post('/phase-10-expired-form', fn () => response()->noContent())->middleware('web');

        $response = $this->post('/phase-10-expired-form')
            ->assertStatus(419)
            ->assertSee('Sesi Halaman Kedaluwarsa')
            ->assertSee('Draf lokal yang sudah tersimpan tetap aman di browser ini.')
            ->assertSee('Muat Ulang Halaman')
            ->assertSee('window.location.replace', false);

        $this->assertCleanErrorPage($response->getContent(), 419);

        Route::get('/phase-10-expired-page', fn () => abort(419));
        $this->get('/phase-10-expired-page')
            ->assertStatus(419)
            ->assertSee('window.location.reload()', false);
    }

    public function test_production_exception_renders_the_branded_500_without_a_database_or_build(): void
    {
        config(['app.debug' => false, 'database.default' => 'unavailable']);
        Vite::shouldReceive('asset')->once()->andThrow(new ViteManifestNotFoundException('Missing build'));
        Route::get('/phase-10-server-error', fn () => throw new RuntimeException('private error detail'));

        $response = $this->get('/phase-10-server-error')
            ->assertStatus(500)
            ->assertSee('Terjadi Gangguan pada Server')
            ->assertSee('Kembali ke Beranda')
            ->assertDontSee('private error detail');

        $this->assertCleanErrorPage($response->getContent(), 500);
    }

    private function assertCleanErrorPage(string $html, int $code): void
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $this->assertSame('id', $xpath->evaluate('string(/html/@lang)'));
        $this->assertSame((string) $code, $xpath->evaluate('normalize-space(//main/h1/span[@class="code"])'));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertSame(1, $xpath->query('//main/a | //main/button')->length);
        $this->assertSame(0, $xpath->query('//img | //svg | //picture | //canvas | //script[@src] | //link[@rel="stylesheet"]')->length);
        $this->assertStringContainsString('Plus Jakarta Sans', $html);
        $this->assertStringNotContainsString('gradient(', $html);
    }
}
