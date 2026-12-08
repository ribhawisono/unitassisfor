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

        $this->post('/admin/academic/schedules/workspace/'.$class->id, ['rows' => [$schedule]])->assertSessionHasNoErrors();
        $schedule['course_name'] = 'Bentrok Kedua';
        $schedule['starts_at'] = '09:00';
        $this->post('/admin/academic/schedules/workspace/'.$class->id, ['rows' => [$schedule]])->assertSessionHas('warning');
        $this->get('/admin/academic/schedules/workspace/'.$class->id)->assertOk()
            ->assertSee('overflow-x-auto', false)
            ->assertSee('Mata Kuliah');

        $schedule['ends_at'] = '07:00';
        $this->post('/admin/academic/schedules/workspace/'.$class->id, ['rows' => [$schedule]])->assertSessionHasErrorsIn('workspaceBatch', 'rows.0.ends_at');

        foreach (['timelines', 'faqs'] as $kind) {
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

    public function test_empty_calendar_has_its_own_tab_and_empty_group_links_are_hidden(): void
    {
        $response = $this->get('/informasi/akademis')->assertOk();

        $response->assertDontSee('Kalender akademik belum diumumkan.')
            ->assertDontSee('Tautan grup resmi belum tersedia.')
            ->assertSee('id="tab-kalender-akademik"', false)
            ->assertSee('Tidak ada agenda yang sesuai.')
            ->assertDontSee('Grup Mahasiswa', false);
    }

    public function test_academic_admin_only_shows_active_period_and_workspace_tabs(): void
    {
        $this->artisan('academic:import-legacy');
        $this->actingAs($this->admin());

        $this->get('/admin/akademik')->assertOk()
            ->assertSee('Jadwal Akademik')
            ->assertSee('Kurikulum / Mata Kuliah')
            ->assertSee('Semester Aktif · Ganjil')
            ->assertSee('Ruang Kerja Kelas')
            ->assertSee('Import JSON')
            ->assertDontSee('/admin/academic/terms', false)
            ->assertDontSee('/admin/academic/classes', false)
            ->assertDontSee('/admin/academic/groups', false)
            ->assertDontSee('Tambah')
            ->assertDontSee('Tabel Jadwal Akademik')
            ->assertDontSee('name="type"', false);
    }

    public function test_admin_edit_button_and_edit_query_open_a_populated_modal(): void
    {
        $this->actingAs($this->admin());
        $id = DB::table('faqs')->insertGetId([
            'placement' => 'akademis',
            'question' => 'Bagaimana cara mendaftar KRS?',
            'answer' => 'Ikuti jadwal pengisian KRS.',
            'is_published' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get('/admin/academic/faqs?edit='.$id)->assertOk();
        $response->assertSee('open: true', false)
            ->assertSee('editing: true', false)
            ->assertSee('Bagaimana cara mendaftar KRS?')
            ->assertSee('Ikuti jadwal pengisian KRS.')
            ->assertSee('Batal')
            ->assertSee('Simpan')
            ->assertSee('openEdit(', false)
            ->assertSee('inline-flex min-h-10 items-center gap-3', false);

        $list = $this->get('/admin/academic/faqs')->assertOk();
        $list->assertSee("this.updateQuery('edit', row.id)", false);
    }
}
