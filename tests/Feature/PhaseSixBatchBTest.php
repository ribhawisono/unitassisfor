<?php

namespace Tests\Feature;

use App\Models\AcademicModule;
use App\Models\User;
use App\Services\ContentMigration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseSixBatchBTest extends TestCase
{
    use RefreshDatabase;

    private function imports(): void
    {
        foreach (['academic:import-kurikulum', 'campus:import-legacy', 'legacy:import-content'] as $command) {
            $this->artisan($command)->assertSuccessful();
        }
    }

    public function test_imports_are_idempotent_and_preserve_edits_and_deletions(): void
    {
        $this->imports();
        $counts = [];
        foreach (['academic_courses', 'campuses', 'campus_facilities', 'attribute_guides', 'attribute_steps', 'attribute_faqs', 'articles', 'events'] as $table) {
            $counts[$table] = DB::table($table)->count();
        }
        $expected = collect(ContentMigration::legacy('kurikulum'))->sum(fn ($s) => count($s['courses']));
        $this->assertSame($expected, $counts['academic_courses']);
        $this->assertSame(3, $counts['campuses']);
        $this->assertSame(4, $counts['attribute_steps']);
        $this->assertSame(3, $counts['attribute_faqs']);
        $this->assertSame(count(ContentMigration::legacy('blog')), $counts['articles']);
        DB::table('academic_courses')->where('id', 1)->update(['name' => 'Edited course']);
        $this->imports();
        foreach ($counts as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $this->assertDatabaseHas('academic_courses', ['id' => 1, 'name' => 'Edited course']);
        DB::table('academic_courses')->delete();
        $this->artisan('academic:import-kurikulum')->assertSuccessful();
        $this->assertDatabaseCount('academic_courses', 0);
        $this->assertSame([], AcademicModule::curriculum()[0]['courses']);
    }

    public function test_fallback_then_database_content_and_public_routes(): void
    {
        $this->assertCount(8, AcademicModule::curriculum());
        $this->assertCount(3, ContentMigration::campuses());
        $this->imports();
        DB::table('campuses')->update(['name' => 'Database campus']);
        $this->get('/informasi/denah-kampus')->assertOk()->assertSee('Database campus');
        $this->get('/informasi/denah')->assertRedirect('/informasi/denah-kampus');
        DB::table('attribute_guides')->update(['title' => 'Database guide']);
        $this->get('/informasi/atribut')->assertOk()->assertSee('Database guide');
        $this->get('/informasi/akademis')->assertOk();
        DB::table('attribute_steps')->delete();
        DB::table('attribute_faqs')->delete();
        $this->get('/informasi/atribut')->assertDontSee('Alur &amp; Tahapan Pengambilan', false)->assertDontSee('Pertanyaan Sering Diajukan (FAQ)');
    }

    public function test_imported_blog_and_events_have_database_only_pagination_and_categories(): void
    {
        $this->imports();
        foreach (['blog' => 'articles', 'events' => 'events'] as $route => $table) {
            $json = $this->getJson('/'.$route.'?page=1')->assertOk()->json();
            $this->assertSame(DB::table($table)->count(), $json['pagination']['total']);
            $this->get('/'.$route.'?page=1')->assertOk()->assertSee(trim($json['html']), false);
        }
        $article = ContentMigration::legacy('blog')[0];
        $this->get('/blog/'.$article['slug'])->assertOk()->assertSee($article['category']);
        DB::table('articles')->delete();
        $this->getJson('/blog')->assertJsonPath('pagination.total', 0);
        $this->get('/blog/'.$article['slug'])->assertNotFound();
        DB::table('events')->delete();
        $this->getJson('/events')->assertJsonPath('pagination.total', 0);
    }

    public function test_admin_modals_course_validation_and_persistence(): void
    {
        $this->imports();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['courses', 'campuses', 'facilities', 'attributes', 'steps', 'attribute-faqs'] as $kind) {
            $this->get('/admin/content/'.$kind)->assertOk()->assertSee('overflow-x-auto', false)->assertSee('min-w-[720px]', false)->assertSee('<dialog', false)->assertDontSee('role="tablist"', false);
        }
        $data = ['semester' => 8, 'code' => 'NEW-TEST', 'name' => 'New course', 'teori_sks' => 2, 'praktikum_sks' => 1, 'praktek_sks' => 0, 'sort_order' => 0, 'is_published' => 1];
        $this->post('/admin/content/courses', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_courses', ['code' => 'NEW-TEST', 'total_sks' => 3]);
        $this->post('/admin/content/courses', array_replace($data, ['semester' => 9]))->assertSessionHasErrors('semester');
        $id = DB::table('academic_courses')->where('code', 'NEW-TEST')->value('id');
        $this->get('/admin/content/courses?edit='.$id)->assertOk()->assertSee('New course');
        $this->put('/admin/content/courses/'.$id, array_replace($data, ['is_published' => 0]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_courses', ['id' => $id, 'is_published' => 0]);
    }

    public function test_public_users_cannot_mutate_content(): void
    {
        $this->post('/admin/content/courses',[])->assertRedirect('/login');
    }
}
