<?php
namespace Tests\Feature;
use App\Models\Article;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveBatchCTest extends TestCase
{
    use RefreshDatabase;

    private function createArticle(string $title, string $slug): void
    {
        Article::create([
            'title' => $title,
            'slug' => $slug,
            'excerpt' => 'searchable excerpt',
            'content' => 'Full body stays private on archive listing.',
            'author_name' => 'Writer',
            'author_npm' => 'TEST',
            'photo_primary' => 'images/logo-unitas.png',
        ]);
    }

    public function test_blog_json_html_parity_and_database_to_legacy_boundary(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->createArticle('DB Article '.$i, 'db-article-'.$i);
        }

        $archive = json_decode(file_get_contents(base_path('data/blog.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertNotEmpty($archive);

        foreach (['/blog?page=2', '/blog?q=tutorial&category=Tutorial', '/blog?category=Mahasiswa'] as $url) {
            $payload = $this->getJson($url)->assertOk()->assertJsonStructure(['html', 'query', 'pagination'])->json();
            $this->get($url)->assertOk()->assertSee(trim($payload['html']), false);
        }

        $pageTwo = $this->getJson('/blog?page=2')->json();
        $this->assertSame(2, $pageTwo['pagination']['page']);
        $this->assertStringContainsString($archive[0]['title'], $pageTwo['html']);
        $this->assertStringNotContainsString('Full body stays private', $pageTwo['html']);
    }

    public function test_events_support_query_category_sort_and_page_filters(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $date = sprintf('2026-%02d-01', $i);
            Event::create([
                'title' => 'CMS Event '.$i,
                'slug' => 'cms-event-'.$i,
                'category' => $i === 8 ? 'Keakraban' : 'Seminar',
                'date' => $date,
                'date_label' => $date,
                'excerpt' => 'Event filter sample',
                'description' => 'Event detail',
            ]);
        }

        foreach ([
            '/events?q=CMS&category=Seminar&sort=oldest&page=1',
            '/events?category=Seminar&sort=newest&page=2',
        ] as $url) {
            $payload = $this->getJson($url)->assertOk()->assertJsonStructure(['html', 'query', 'pagination'])->json();
            $this->get($url)->assertOk()->assertSee(trim($payload['html']), false);
        }

        $this->assertSame(1, $this->getJson('/events?q=Event+8&category=Keakraban')->json('pagination.total'));
        $this->assertStringContainsString('CMS Event 1', $this->getJson('/events?category=Seminar&sort=oldest')->json('html'));
        $this->assertSame(2, $this->getJson('/events?category=Seminar&page=2')->json('pagination.page'));
        $url = '/events?q=CMS&category=Seminar&sort=oldest&page=99';
        foreach ([false, true] as $imported) {
            if ($imported) app(\App\Services\ContentMigration::class)->run('events');
            $payload = $this->getJson($url)->assertOk()->assertJsonPath('pagination.page', 2)
                ->assertJsonPath('query.page', 2)->assertJsonPath('pagination.total', 7)->json();
            $this->assertStringContainsString('CMS Event 7', $payload['html']);
            $this->get($url)->assertRedirect(url('/events').'?q=CMS&category=Seminar&sort=oldest&page=2');
            $this->getJson('/events?q=absent-course&page=99')->assertJsonPath('pagination.page', 1)
                ->assertJsonPath('pagination.total', 0);
        }
    }

    public function test_module_json_html_parity_preserves_schedule_params_and_missing_file_fallback(): void
    {
        $html = $this->get('/informasi/akademis?module_semester=8&module_page=1&open=17&semester=3&kelas=R3A&mode=kuliah&hari=Senin&cari=Basis#kurikulum')
            ->assertOk()
            ->assertSee('Modul Belum Tersedia')
            ->assertSee('name="open" value="17"', false)
            ->assertSee('name="kelas" value="R3A"', false);

        foreach ([
            '/informasi/akademis?module_q=database&module_semester=3&module_page=1&open=17&kelas=R3A',
            '/informasi/akademis?module_semester=8&module_page=2',
        ] as $url) {
            $payload = $this->getJson($url)->assertOk()->assertJsonStructure(['html', 'query', 'pagination'])->json();
            $this->get($url)->assertOk()->assertSee(trim($payload['html']), false);
        }

        $payload = $this->getJson('/informasi/akademis?module_q=database&open=17&semester=3&kelas=R3A&mode=kuliah&hari=Senin&cari=Basis')->json();
        $this->assertSame('17', $payload['query']['preserved']['open']);
        $this->assertSame('3', $payload['query']['preserved']['semester']);
        $this->assertSame('R3A', $payload['query']['preserved']['kelas']);
        $this->assertSame('kurikulum', $payload['query']['fragment']);
    }
}
