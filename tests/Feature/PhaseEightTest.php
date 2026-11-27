<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Article;
use App\Models\Event;
use App\Models\Information;
use App\Support\ArticleHtml;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    private function richHtml(): string
    {
        return '<h2>HeadingEIGHT</h2><h3>Subheading</h3><p><strong>Tebal</strong> <em>Miring</em> <b>Bold</b> <i>Italic</i> <u>Garis</u> <s>Coret</s><br></p>'
            .'<ul><li>Butir</li></ul><ol><li>Nomor</li></ol><blockquote>Kutipan</blockquote>'
            .'<a href="https://example.org/panduan?a=1&amp;b=2" onclick="alertEIGHT()">Panduan</a>'
            .'<script>alertEIGHT()</script><img src="x" onerror="alertEIGHT()"><a href="javascript:alertEIGHT()">Bahaya</a>';
    }

    private function assertRichSafe(string $html): void
    {
        foreach (['<h2>', '<h3>', '<strong>', '<em>', '<b>', '<i>', '<u>', '<s>', '<ul>', '<ol>', '<li>', '<blockquote>', '<a href="https://example.org/'] as $tag) {
            $this->assertStringContainsString($tag, $html);
        }
        $this->assertStringContainsString('target="_blank" rel="noopener noreferrer"', $html);
        foreach (['<script', 'onerror', 'onclick', 'javascript:', 'alertEIGHT'] as $unsafe) {
            $this->assertStringNotContainsString($unsafe, $html);
        }
    }

    public function test_admin_rich_content_saves_and_renders_safely_on_all_three_modules(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::fake('public');
        $html = $this->richHtml();
        $image = UploadedFile::fake()->createWithContent('cover.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xkAAAAASUVORK5CYII='));
        $this->post('/admin/articles', ['title' => 'Rich article', 'author_name' => 'Redaksi', 'content' => $html, 'photo_primary' => $image])
            ->assertRedirect()->assertSessionHasNoErrors();
        $article = Article::where('title', 'Rich article')->firstOrFail();
        $this->assertRichSafe($article->content);
        $this->get('/blog/'.$article->slug)->assertOk()->assertSee($article->content, false)->assertDontSee('alertEIGHT');
        $this->put('/admin/articles/'.$article->id, ['title' => $article->title, 'author_name' => 'Redaksi', 'content' => $html])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertRichSafe($article->fresh()->content);
        $this->get('/admin/articles/'.$article->id.'/edit')->assertOk()->assertSee(e($article->content), false);

        $eventPayload = ['title' => 'Rich event', 'category' => 'Seminar', 'date' => '2026-11-27',
            'date_label' => '27 November 2026', 'excerpt' => 'Ringkasan', 'description' => $html];
        $this->post('/admin/events', $eventPayload)->assertRedirect()->assertSessionHasNoErrors();
        $event = Event::where('title', 'Rich event')->firstOrFail();
        $this->assertRichSafe($event->description);
        $this->get('/events/'.$event->slug)->assertOk()->assertSee($event->description, false)->assertDontSee('alertEIGHT');
        $this->put('/admin/events/'.$event->id, $eventPayload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertRichSafe($event->fresh()->description);
        $this->get('/admin/events/'.$event->id.'/edit')->assertOk()->assertSee(e($event->description), false);

        $infoPayload = ['title' => 'Rich info', 'category' => 'Panduan KRS & Praktikum', 'excerpt' => 'Ringkasan', 'content' => $html, 'is_active' => 1];
        $this->post('/admin/informasi', $infoPayload)->assertRedirect()->assertSessionHasNoErrors();
        $info = Information::where('title', 'Rich info')->firstOrFail();
        $this->assertRichSafe($info->content);
        $this->put('/admin/informasi/'.$info->id, $infoPayload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertRichSafe($info->fresh()->content);
        $this->get('/admin/informasi/'.$info->id.'/edit')->assertOk()->assertSee(e($info->content), false);
        // Rendering must also sanitize historical records that predate the rich editor.
        $info->update(['content' => $html]);
        foreach (['/informasi/akademis?open='.$info->id, '/'] as $path) {
            $this->get($path)->assertOk()->assertSee('HeadingEIGHT')->assertSee('rich-content')->assertDontSee('alertEIGHT')->assertDontSee('onerror="alertEIGHT', false);
        }
    }

    public function test_sanitizer_rejects_encoded_unsafe_link_schemes(): void
    {
        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'java&#x09;script:alert(1)', 'data:text/html,bad', '//evil.example', '/\\evil.example'] as $href) {
            $this->assertSame('Link', ArticleHtml::sanitize('<a href="'.$href.'" onmouseover="bad()">Link</a>'));
        }
        $this->assertSame('Baris satu<br>Baris dua', ArticleHtml::sanitize("Baris satu\nBaris dua"));
        $this->assertSame(ArticleHtml::sanitize($this->richHtml()), ArticleHtml::sanitize(ArticleHtml::sanitize($this->richHtml())));
    }

    public function test_rich_editor_renders_on_all_admin_content_forms(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->artisan('legacy:import-content')->assertSuccessful();
        $info = Information::create(['title' => 'Info', 'category' => 'Akademik', 'excerpt' => 'Ringkasan', 'content' => '<h2>Isi</h2>']);
        foreach (['/admin/articles/create', '/admin/articles/'.Article::first()->id.'/edit', '/admin/events',
            '/admin/events/'.Event::first()->id.'/edit', '/admin/informasi', '/admin/informasi/'.$info->id.'/edit'] as $path) {
            $this->get($path)->assertOk()->assertSee('richEditor(')->assertSee('max-w-5xl')->assertSee('min-h-[380px]', false)->assertSee('x-ref="field"', false);
        }
    }

    public function test_blog_sort_and_shared_filter_contract_preserve_html_json_parity(): void
    {
        foreach (['Oldest' => '2020-01-01', 'Newest' => '2026-11-27'] as $title => $date) {
            Article::create(['title' => 'SortEIGHT '.$title, 'slug' => strtolower($title).'-eight', 'author_name' => 'Admin',
                'author_npm' => 'ADMIN', 'photo_primary' => 'images/logo-unitas.png', 'content' => 'Konten', 'created_at' => $date]);
        }
        foreach (['oldest' => ['Oldest', 'Newest'], 'newest' => ['Newest', 'Oldest']] as $sort => $order) {
            $url = '/blog?q=SortEIGHT&sort='.$sort;
            $json = $this->getJson($url)->assertOk()->assertJsonPath('query.sort', $sort)->json();
            $this->get($url)->assertOk()->assertSee(trim($json['html']), false)->assertSeeInOrder(['SortEIGHT '.$order[0], 'SortEIGHT '.$order[1]]);
        }
        foreach (['/blog', '/events'] as $url) {
            $this->get($url)->assertOk()->assertSeeInOrder(['name="category"', 'name="sort"', 'name="q"', 'type="submit"'], false)
                ->assertSee('grid-cols-1 lg:grid-cols-4', false);
        }
        $this->getJson('/blog?sort=unexpected')->assertJsonPath('query.sort', 'newest');
    }
}
