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

        $fieldNames = [];
        foreach ($xpath->query('.//input | .//select | .//textarea', $form) as $field) {
            $fieldNames[] = $field->getAttribute('name');
        }
        $this->assertSame(['_token', 'anonymous', 'anonymous', 'name', 'npm', 'message'], $fieldNames);

        $token = $xpath->evaluate('string(.//input[@name="_token"]/@value)', $form);
        $this->assertNotEmpty($token);
        $cookieName = config('session.cookie');
        $cookie = $page->getCookie($cookieName, decrypt: false);
        $this->assertNotNull($cookie);

        // Replay the encrypted cookie from GET and load session state from storage for POST.
        $this->withUnencryptedCookie($cookieName, $cookie->getValue());
        $this->app['session']->forgetDrivers();
        $url = 'https://public.example.test'.$form->getAttribute('action');
        $fields = [
            'anonymous' => '0',
            'name' => 'Nadia Putri',
            'npm' => '202433501234',
            'message' => 'Tolong perbarui jadwal praktikum di halaman akademik.',
        ];
        $this->post($url, $fields)->assertStatus(419);
        $this->assertDatabaseCount('aspirasis', 0);

        $this->app['session']->forgetDrivers();
        $invalidFields = array_replace($fields, ['npm' => '20243350123', 'message' => 'Halo']);
        $this->post($url, $invalidFields + ['_token' => $token])
            ->assertStatus(303)->assertHeader('Location', '/kontak/aspirasi');
        $this->assertDatabaseCount('aspirasis', 0);

        $this->app['session']->forgetDrivers();
        $invalidPage = $this->get($url)->assertOk()
            ->assertSee('Aspirasi belum terkirim.')
            ->assertSee('id="aspirasi-npm-error"', false)
            ->assertSee('id="aspirasi-message-error"', false)
            ->assertSee('NPM harus terdiri dari 12 digit.')
            ->assertSee('Pesan aspirasi harus berisi minimal 5 karakter.')
            ->assertSee('value="Nadia Putri"', false)
            ->assertSee('value="20243350123"', false)
            ->assertSee('>Halo</textarea>', false);
        $invalidPage->assertDontSee('Aspirasi telah tersimpan');

        $this->app['session']->forgetDrivers();
        $response = $this->post($url, $fields + ['_token' => $token]);
        $response->assertStatus(303)->assertHeader('Location', '/kontak/aspirasi');
        $this->assertDatabaseHas('aspirasis', array_replace($fields, ['anonymous' => false]));
        $this->assertDatabaseCount('aspirasis', 1);

        $this->app['session']->forgetDrivers();
        $this->get('https://public.example.test'.$response->headers->get('Location'))
            ->assertOk()->assertSee('Aspirasi telah tersimpan');
    }
}
