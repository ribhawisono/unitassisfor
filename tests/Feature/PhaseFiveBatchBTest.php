<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AcademicResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PhaseFiveBatchBTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_legacy_import_counts_and_is_idempotent(): void
    {
        $this->artisan('academic:import-legacy')->assertSuccessful();
        $this->assertDatabaseCount('academic_terms', 1);
        $this->assertDatabaseCount('academic_classes', 36);
        $this->assertDatabaseCount('academic_schedules', 53);
        $this->assertDatabaseCount('academic_schedule_dates', 180);

        $faqCount = DB::table('faqs')->count();
        DB::table('academic_schedules')->where('id', 1)->update(['course_name' => 'Admin edit']);
        $this->artisan('academic:import-legacy')->assertSuccessful();

        $this->assertDatabaseCount('academic_classes', 36);
        $this->assertDatabaseCount('academic_schedules', 53);
        $this->assertDatabaseCount('faqs', $faqCount);
        $this->assertDatabaseHas('academic_schedules', ['id' => 1, 'course_name' => 'Admin edit']);
    }

    public function test_crud_validation_conflict_warning_and_mobile_safe_admin(): void
    {
        $this->artisan('academic:import-legacy');
        $this->actingAs($this->admin());
        $class = DB::table('academic_classes')->first();
        $schedule = [
            'class_id' => $class->id,
            'type' => 'kuliah',
            'course_name' => 'Tes Bentrok',
            'lecturer' => 'Dosen X',
            'room' => 'A1',
            'sks' => 3,
            'weekday' => 'Senin',
            'starts_at' => '08:00',
            'ends_at' => '10:00',
            'dates_before' => '2026-10-01',
            'dates_after' => '2026-12-01',
        ];

        $this->post('/admin/academic/schedules', $schedule)->assertSessionHasNoErrors();
        $schedule['course_name'] = 'Bentrok Kedua';
        $schedule['starts_at'] = '09:00';
        $this->post('/admin/academic/schedules', $schedule)->assertSessionHas('warning');
        $this->get('/admin/academic/schedules')->assertOk()
            ->assertSee('overflow-x-auto', false)
            ->assertSee('min-w-[760px]', false);

        $schedule['ends_at'] = '07:00';
        $this->post('/admin/academic/schedules', $schedule)->assertSessionHasErrors('ends_at');

        foreach (['terms', 'classes', 'timelines', 'groups', 'faqs'] as $kind) {
            $this->get('/admin/academic/'.$kind)->assertOk();
        }
    }

    public function test_scoped_fallback_and_public_data_bindings(): void
    {
        $resolver = app(AcademicResolver::class);
        $this->assertSame('2026/2027', $resolver->schedules()['tahun_ajaran']);
        $this->assertCount(4, $resolver->faqs('home'));
        $this->artisan('academic:import-legacy');
        $this->assertCount(36, $resolver->schedules()['kelas']);

        DB::table('faqs')->where('placement', 'home')->delete();
        $this->assertSame([], $resolver->faqs('home'));
        $this->get('/informasi/akademis?semester=3&kelas=R3A&mode=kuliah&hari=Senin&cari=Basis&open=2')->assertOk();
        $this->get('/about/prodi')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_empty_timeline_and_group_links_do_not_render_on_academic_page(): void
    {
        $response = $this->get('/informasi/akademis')->assertOk();

        $response->assertDontSee('Kalender akademik belum diumumkan.')
            ->assertDontSee('Tautan grup resmi belum tersedia.')
            ->assertDontSee('Kalender Akademik', false)
            ->assertDontSee('Grup Mahasiswa', false);
    }

    public function test_academic_admin_uses_sidebar_navigation_and_table_first_modal_layout(): void
    {
        $this->artisan('academic:import-legacy');
        $this->actingAs($this->admin());

        $response = $this->get('/admin/academic/schedules')->assertOk();
        $response->assertDontSee('aria-label="Kelola data akademik"', false)
            ->assertSee('Periode Akademik', false)
            ->assertSee('Kelas', false)
            ->assertSee('<select name="term"', false)
            ->assertSee('<select name="class"', false)
            ->assertSee('<select name="type"', false)
            ->assertSee('overflow-x-auto', false);

        $markup = $response->getContent();
        $this->assertLessThan(
            strpos($markup, ':action="formAction"'),
            strpos($markup, 'aria-label="Tabel Jadwal Akademik"'),
            'The data table should appear before the create/edit modal form.'
        );
    }

    public function test_admin_edit_button_and_edit_query_open_a_populated_modal(): void
    {
        $this->actingAs($this->admin());
        $id = DB::table('academic_group_links')->insertGetId([
            'title' => 'Grup Angkatan Uji',
            'url' => 'https://chat.whatsapp.com/example',
            'cohort_year' => 2025,
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get('/admin/academic/groups?edit='.$id)->assertOk();
        $response->assertSee('open: true', false)
            ->assertSee('editing: true', false)
            ->assertSee('Grup Angkatan Uji')
            ->assertSee('Tautan WhatsApp/Telegram')
            ->assertSee('Batal')
            ->assertSee('Simpan')
            ->assertSee('openEdit(', false)
            ->assertSee('inline-flex min-h-10 items-center gap-3', false);

        $list = $this->get('/admin/academic/groups')->assertOk();
        $list->assertSee("this.updateQuery('edit', row.id)", false);
    }
}
