<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseEightTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_navigation_links_fill_their_rows(): void
    {
        $response = $this->get('/')->assertOk();
        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $links = (new DOMXPath($document))->query('//nav[@id="mobile-nav-menu"]//a');
        $this->assertGreaterThan(6, $links->length);
        foreach ($links as $link) {
            foreach (['flex', 'w-full', 'px-4', 'py-3', 'rounded-xl'] as $class) {
                $this->assertContains($class, explode(' ', $link->getAttribute('class')));
            }
        }
    }

    public function test_scroll_button_is_present_once_on_public_and_admin_pages(): void
    {
        foreach (['/', '/events', '/blog', '/informasi/akademis', '/about/struktural', '/login'] as $path) {
            $response = $this->get($path)->assertOk();
            $this->assertSame(1, substr_count($response->getContent(), 'aria-label="Kembali ke atas"'));
            $response->assertSee('@scroll.window.passive', false)->assertSee('md:hidden', false);
        }
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['/admin', '/admin/periods', '/admin/settings'] as $path) {
            $response = $this->get($path)->assertOk();
            $this->assertSame(1, substr_count($response->getContent(), 'aria-label="Kembali ke atas"'));
        }
    }
}
