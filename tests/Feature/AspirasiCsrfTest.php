<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AspirasiCsrfTest extends TestCase
{
    use RefreshDatabase;

    public function test_browser_posts_aspirasi_with_its_session_cookie_and_form_token(): void
    {
        // Laravel skips CSRF checks under PHPUnit by default. Keep the real check active here.
        $this->app->bind(ValidateCsrfToken::class, static fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        config(['session.driver' => 'database']);
        URL::forceRootUrl('http://internal.example.test');
        $page = $this->get('https://public.example.test/kontak/aspirasi')->assertOk();

        $document = new DOMDocument;
        $document->loadHTML($page->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $form = $xpath->query('//form[@method="POST"][.//input[@name="_token"]]')->item(0);
        $this->assertNotNull($form);
        $this->assertSame('/kontak/aspirasi', $form->getAttribute('action'));
        $this->assertTrue($page->baseResponse->headers->hasCacheControlDirective('no-store'));

        $token = $xpath->evaluate('string(.//input[@name="_token"]/@value)', $form);
        $this->assertNotEmpty($token);
        $cookieName = config('session.cookie');
        $cookie = $page->getCookie($cookieName, decrypt: false);
        $this->assertNotNull($cookie);

        // Replay the encrypted cookie from GET and load session state from storage for POST.
        $this->withUnencryptedCookie($cookieName, $cookie->getValue());
        $this->app['session']->forgetDrivers();
        $url = 'https://public.example.test'.$form->getAttribute('action');
        $fields = ['anonymous' => '1', 'message' => 'Perbarui jadwal kuliah.'];
        $this->post($url, $fields)->assertStatus(419);
        $this->assertDatabaseCount('aspirasis', 0);

        $this->app['session']->forgetDrivers();
        $response = $this->post($url, $fields + ['_token' => $token]);
        $response->assertStatus(303)->assertHeader('Location', '/kontak/aspirasi');
        $this->assertDatabaseHas('aspirasis', ['anonymous' => true, 'message' => $fields['message']]);
        $this->assertDatabaseCount('aspirasis', 1);

        $this->app['session']->forgetDrivers();
        $this->get('https://public.example.test'.$response->headers->get('Location'))
            ->assertOk()->assertSee('Aspirasi telah tersimpan');
    }
}
