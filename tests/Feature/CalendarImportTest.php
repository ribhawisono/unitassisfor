<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AcademicResolver;
use Database\Seeders\StructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalendarImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_appends_or_replaces_only_the_selected_year_and_logs_the_change(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->import('2025/2026', 'Agenda lama')->assertSessionHasNoErrors();
        $this->import('2026/2027', 'Agenda gasal')->assertSessionHasNoErrors();
        $this->import('2026/2027', 'Agenda genap', semester: 'Genap')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('academic_timelines', 3);

        $this->import('2026/2027', 'Agenda pengganti', 'replace')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('academic_timelines', 2);
        $this->assertDatabaseHas('academic_timelines', ['title' => 'Agenda lama']);
        $this->assertDatabaseHas('admin_activity_logs', ['subject_label' => 'Timpa kalender 2026/2027 · 1 agenda']);
        $resolver = app(AcademicResolver::class);
        $this->assertNull($resolver->activeTerm());
        $this->assertSame(['Agenda pengganti', 'Agenda lama'], collect($resolver->timelines())->pluck('title')->all());
    }

    public function test_invalid_replacement_preserves_the_existing_calendar(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->import('2026/2027', 'Ujian')->assertSessionHasNoErrors();
        foreach (['2026-02-30', '2026-09-07/2026-09-01'] as $date) {
            $this->import('2026/2027', 'Invalid', 'replace', date: $date)->assertSessionHasErrors('calendar_json');
        }
        $this->assertDatabaseHas('academic_timelines', ['title' => 'Ujian']);
        $this->assertDatabaseCount('academic_timelines', 1);
    }

    public function test_unitas_counts_only_the_three_operational_divisions(): void
    {
        $this->seed(StructureSeeder::class);
        $this->get('/about/unitas')->assertOk()->assertViewHas('divisionCount', 3);
    }

    private function import(string $year, string $title, string $mode = 'append', string $semester = 'Gasal', string $date = '2026-09-01')
    {
        return $this->post(route('admin.calendar.import'), [
            'mode' => $mode,
            'calendar_json' => json_encode([
                'tahun_akademik' => $year, 'catatan_kaki' => 'Catatan resmi',
                'items' => [['semester' => $semester, 'no' => 1, 'tanggal' => $date, 'kegiatan' => $title, 'keterangan' => null]],
            ], JSON_THROW_ON_ERROR),
        ]);
    }
}
