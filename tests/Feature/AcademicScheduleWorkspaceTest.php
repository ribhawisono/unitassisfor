<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AcademicScheduleImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcademicScheduleWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    private const SCHEDULES = '/admin/academic/schedules';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_open_uses_the_full_class_key_and_keeps_existing_class_metadata(): void
    {
        $term = $this->term();
        $class = $this->academicClass($term);
        DB::table('academic_classes')->where('id', $class)->update(['cohort_year' => 2024]);
        $otherTerm = $this->term('genap');
        $this->academicClass($otherTerm);

        $this->post(self::SCHEDULES.'/workspace', ['term_id' => $term, 'semester' => 5, 'code' => 'R5G'])
            ->assertRedirect($this->workspace($class));
        $this->assertDatabaseCount('academic_classes', 2);

        $created = $this->post(self::SCHEDULES.'/workspace', ['term_id' => $term, 'semester' => 3, 'code' => 'R5G']);
        $newClass = DB::table('academic_classes')->where('term_id', $term)->where('semester', 3)->first();
        $created->assertRedirect($this->workspace($newClass->id));
        $this->get(self::SCHEDULES)->assertOk()->assertSee('Cari & Pilih Kelas')->assertSee($this->workspace($newClass->id));
        $this->get($this->workspace($class))->assertOk()->assertSee('Kelas R5G')->assertSee('Angkatan 2024');
    }

    public function test_batch_retains_invalid_rows_and_saves_corrected_rows_in_day_and_time_order(): void
    {
        $class = $this->academicClass($this->term());
        $url = $this->workspace($class);
        $rows = [
            $this->schedule(['course_name' => 'Statistika', 'weekday' => 'Sabtu']),
            $this->schedule(['course_name' => 'Pemrograman', 'starts_at' => '12:00', 'ends_at' => '11:00']),
            $this->schedule(['course_name' => 'Basis Data', 'dates_before' => "2026-12-07\n2026-12-07", 'class_id' => 999]),
        ];

        $this->from($url)->post($url, ['rows' => $rows])
            ->assertRedirect($url.'#batch-title')
            ->assertSessionHasErrorsIn('workspaceBatch', 'rows.1.ends_at')
            ->assertSessionHasInput('rows.0.course_name', 'Statistika');
        $this->assertDatabaseCount('academic_schedules', 0);
        $this->get($url)->assertOk()->assertSee('Jam selesai harus setelah jam mulai.')->assertSee('Statistika');

        $rows[1]['ends_at'] = '14:00';
        $this->post($url, ['rows' => $rows])->assertRedirect($url)->assertSessionHas('success', '3 jadwal berhasil disimpan untuk kelas R5G.');
        $this->assertDatabaseCount('academic_schedules', 3);
        $this->assertDatabaseHas('academic_schedules', ['class_id' => $class, 'course_name' => 'Basis Data', 'lecturer' => '', 'room' => '']);
        $this->assertDatabaseCount('academic_schedule_dates', 1);
        $this->get($url)->assertOk()->assertSeeInOrder(['Basis Data', 'Pemrograman', 'Statistika']);
    }

    public function test_existing_rows_can_be_edited_and_deleted_only_in_their_workspace(): void
    {
        $term = $this->term();
        $class = $this->academicClass($term);
        $other = $this->academicClass($term, 'R5F');
        $url = $this->workspace($class);
        $this->post($url, ['rows' => [$this->schedule(['dates_before' => '2026-12-07'])]])->assertRedirect($url);
        $id = DB::table('academic_schedules')->value('id');
        $edit = $url.'?edit='.$id;
        $changes = $this->schedule(['course_name' => 'Jaringan', 'dates_after' => '2026-12-21', 'class_id' => $other]);

        $this->get($edit)->assertOk()->assertSee('Edit Algoritma')->assertSee('2026-12-07');
        $this->get($this->workspace($other).'?edit='.$id)->assertNotFound();
        $this->put($this->workspace($other).'/'.$id, $changes)->assertNotFound();
        $this->delete($this->workspace($other).'/'.$id)->assertNotFound();
        $this->put($url.'/'.$id, array_replace($changes, ['dates_after' => '21/12/2026']))
            ->assertRedirect($edit.'#edit-jadwal')->assertSessionHasErrorsIn('workspaceEdit', 'dates_after');
        $this->put($url.'/'.$id, $changes)->assertRedirect($url)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('academic_schedules', ['id' => $id, 'class_id' => $class, 'course_name' => 'Jaringan']);
        $this->assertDatabaseHas('academic_schedule_dates', ['schedule_id' => $id, 'meeting_date' => '2026-12-21', 'phase' => 'sesudah_uts']);
        $this->assertDatabaseCount('academic_schedule_dates', 1);
        $this->delete($url.'/'.$id)->assertRedirect($url);
        $this->assertDatabaseCount('academic_schedules', 0);
        $this->assertDatabaseCount('academic_schedule_dates', 0);
    }

    public function test_import_skips_conflicting_rows_reports_invalid_rows_and_is_safe_to_repeat(): void
    {
        $term = $this->term();
        $class = $this->academicClass($term);
        $anotherTerm = $this->term('genap');
        $otherClass = $this->academicClass($anotherTerm);
        $this->post($this->workspace($class), ['rows' => [$this->schedule(['lecturer' => 'Dosen A'])]]);
        $this->post($this->workspace($otherClass), ['rows' => [$this->schedule(['lecturer' => 'Dosen B', 'weekday' => 'Selasa'])]]);
        $template = json_decode(AcademicScheduleImport::TEMPLATE, true, flags: JSON_THROW_ON_ERROR);
        $row = $template['classes'][0]['jadwal'][0];
        $template['classes'][0]['jadwal'] = [
            $row,
            array_replace($row, [
                'mata_kuliah' => 'Praktikum Sistem', 'jenis' => 'Praktikum', 'jam_mulai' => '10:00', 'jam_selesai' => '11:00',
                'dosen' => 'Dosen A', 'kode_mata_kuliah' => 'SI100', 'catatan' => 'Bawa laptop', 'urutan' => 5,
                'tanggal_sebelum_uts' => ['2026-12-07'],
            ]),
            array_replace($row, ['mata_kuliah' => 'Waktu Tidak Valid', 'jam_selesai' => '07:00']),
            array_replace($row, ['mata_kuliah' => 'Bentrok Dalam Impor', 'jam_mulai' => '10:15', 'jam_selesai' => '11:15']),
        ];
        $template['classes'][] = ['kelas' => 'R5H', 'semester' => 5, 'jadwal' => [
            array_replace($row, ['mata_kuliah' => 'Bentrok Dosen', 'dosen' => 'Dosen A']),
            array_replace($row, ['mata_kuliah' => 'Sterilisasi Lab', 'hari' => 'Selasa', 'dosen' => 'Dosen B']),
        ]];
        $template['classes'][] = ['kelas' => 'R5I', 'semester' => 5, 'jadwal' => [$row + ['kolom_salah' => true]]];
        $payload = ['import_term_id' => $term, 'json' => json_encode($template, JSON_THROW_ON_ERROR)];
        $reportUrl = self::SCHEDULES.'?panel=import&import_term='.$term;

        $this->post(self::SCHEDULES.'/import', $payload)->assertRedirect($reportUrl);
        $this->get($reportUrl)->assertOk()->assertSee('2 jadwal tersimpan · 3 bentrok dilewati · 2 entri tidak valid')
            ->assertSee('Bentrok Dalam Impor')->assertSee('Bentrok Dosen')->assertSee('Dosen sudah mengajar')->assertSee('kolom_salah');
        $this->assertDatabaseCount('academic_schedules', 4);
        $this->assertDatabaseMissing('academic_classes', ['code' => 'R5I']);
        $this->assertDatabaseHas('academic_schedules', ['class_id' => $class, 'course_name' => 'Praktikum Sistem', 'type' => 'praktikum', 'course_code' => 'SI100', 'sort_order' => 5, 'note' => 'Bawa laptop']);
        $this->assertDatabaseCount('academic_schedule_dates', 1);

        $this->post(self::SCHEDULES.'/import', $payload)->assertRedirect($reportUrl);
        $this->get($reportUrl)->assertSee('0 jadwal tersimpan · 5 bentrok dilewati · 2 entri tidak valid');
        $this->assertDatabaseCount('academic_schedules', 4);
    }

    public function test_import_handles_uploaded_json_and_rejects_malformed_documents(): void
    {
        $term = $this->term();
        $url = self::SCHEDULES.'?panel=import';
        $this->from($url)->post(self::SCHEDULES.'/import', ['import_term_id' => $term, 'json' => '{"classes":{}}'])
            ->assertRedirect($url)->assertSessionHasErrorsIn('import', 'json');
        $this->assertDatabaseCount('academic_classes', 0);

        $file = UploadedFile::fake()->createWithContent('jadwal.json', AcademicScheduleImport::TEMPLATE);
        $this->post(self::SCHEDULES.'/import', ['import_term_id' => $term, 'json_file' => $file])
            ->assertRedirect($url.'&import_term='.$term)->assertSessionHas('scheduleImportReport.saved', 1);
        $this->assertDatabaseHas('academic_classes', ['term_id' => $term, 'code' => 'R5G', 'semester' => 5]);
        $this->assertDatabaseHas('academic_schedules', ['type' => 'kuliah', 'course_name' => 'Rekayasa Perangkat Lunak']);
    }

    public function test_public_search_and_schedule_use_the_same_published_period(): void
    {
        $this->artisan('academic:import-legacy')->assertSuccessful();
        $term = DB::table('academic_terms')->value('id');
        $publishedClass = $this->academicClass($term, 'R5W');
        $draftClass = $this->academicClass($this->term('genap'));
        $this->post($this->workspace($publishedClass), ['rows' => [$this->schedule(['course_name' => 'Jadwal Uji Publik'])]]);
        $this->post($this->workspace($draftClass), ['rows' => [$this->schedule(['course_name' => 'Jadwal Uji Draf'])]]);

        $this->get('/informasi/akademis')->assertOk()->assertSee('Jadwal Uji Publik')->assertDontSee('Jadwal Uji Draf');
    }

    private function term(string $term = 'ganjil'): int
    {
        return DB::table('academic_terms')->insertGetId(['academic_year' => '2026/2027', 'term' => $term]);
    }

    private function academicClass(int $term, string $code = 'R5G'): int
    {
        return DB::table('academic_classes')->insertGetId(['term_id' => $term, 'semester' => 5, 'code' => $code]);
    }

    private function workspace(int $id): string
    {
        return self::SCHEDULES.'/workspace/'.$id;
    }

    private function schedule(array $overrides = []): array
    {
        return array_replace([
            'type' => 'kuliah', 'course_name' => 'Algoritma', 'weekday' => 'Senin',
            'starts_at' => '08:00', 'ends_at' => '10:00', 'sks' => 3,
        ], $overrides);
    }
}
