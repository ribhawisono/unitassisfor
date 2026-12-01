<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Release350Test extends TestCase
{
    use RefreshDatabase;

    public function test_import_accepts_single_class_without_explicit_semester(): void
    {
        $term = $this->term('ganjil');
        $otherTerm = $this->term('genap');
        DB::table('academic_classes')->insert(['term_id' => $otherTerm, 'code' => 'R5G', 'semester' => 7]);
        $this->import($term, ['kelas' => 'R5G', 'jadwal' => [[
            'hari' => 'Senin', 'mata_kuliah' => 'Basis Data', 'sks' => 3,
            'jam_mulai' => '08:00', 'jam_selesai' => '10:30',
        ]]])->assertSessionHas('scheduleImportReport.saved', 1);

        $class = DB::table('academic_classes')->where('term_id', $term)->first();
        $this->assertNotNull($class);
        $this->assertSame('R5G', $class->code);
        $this->assertEquals(5, $class->semester);
        $this->assertDatabaseHas('academic_schedules', ['class_id' => $class->id, 'course_name' => 'Basis Data']);
    }

    public function test_import_accepts_combined_time_ranges_and_reports_invalid_ranges(): void
    {
        $term = $this->term('ganjil');
        $row = ['hari' => 'Senin', 'mata_kuliah' => 'Jaringan', 'sks' => 3];

        $this->import($term, ['classes' => [['kelas' => 'R5G', 'semester' => 5, 'jadwal' => [
            $row + ['jam' => '08:00 - 10:30'],
            $row + ['waktu' => '10:30–11:30'],
            $row + ['jam_mulai' => '11:30 - 12:30'],
            $row + ['jam' => '13:30 - 12:30'],
            $row + ['waktu' => 'siang'],
        ]]]])->assertSessionHas('scheduleImportReport.saved', 3)
            ->assertSessionHas('scheduleImportReport.invalid.0.reasons.0', 'Jam selesai harus setelah jam mulai.')
            ->assertSessionHas('scheduleImportReport.invalid.1.reasons.0', 'Rentang jam harus menggunakan format HH:MM - HH:MM.');

        $this->assertDatabaseCount('academic_schedules', 3);
        foreach ([['08:00', '10:30'], ['10:30', '11:30'], ['11:30', '12:30']] as [$start, $end]) {
            $this->assertDatabaseHas('academic_schedules', ['starts_at' => $start, 'ends_at' => $end]);
        }
    }

    public function test_single_class_uses_existing_semester_and_requires_it_if_the_code_is_ambiguous(): void
    {
        $term = $this->term('ganjil');
        $class = DB::table('academic_classes')->insertGetId(['term_id' => $term, 'code' => 'R5G', 'semester' => 7]);
        $document = ['kelas' => 'R5G', 'jadwal' => [[
            'hari' => 'Senin', 'mata_kuliah' => 'Basis Data', 'sks' => 3, 'jam' => '08:00 - 10:30',
        ]]];

        $this->import($term, $document)->assertSessionHas('scheduleImportReport.saved', 1);
        $this->assertDatabaseCount('academic_classes', 1);
        $this->assertDatabaseHas('academic_schedules', ['class_id' => $class, 'course_name' => 'Basis Data']);

        DB::table('academic_classes')->insert(['term_id' => $term, 'code' => 'R5G', 'semester' => 5]);
        $this->import($term, $document)->assertSessionHas('scheduleImportReport.saved', 0)
            ->assertSessionHas('scheduleImportReport.invalid.0.reasons.0', 'Semester wajib diisi.');
        $this->assertDatabaseCount('academic_schedules', 1);
    }

    private function term(string $kind): int
    {
        return DB::table('academic_terms')->insertGetId(['academic_year' => '2026/2027', 'term' => $kind]);
    }

    private function import(int $term, array $document)
    {
        return $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post('/admin/academic/schedules/import', [
                'import_term_id' => $term,
                'json' => json_encode($document, JSON_THROW_ON_ERROR),
            ])->assertRedirect('/admin/academic/schedules?panel=import&import_term='.$term);
    }
}
