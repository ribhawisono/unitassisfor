<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Release360Test extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = '/admin/akademik';

    private const SCHEDULES = '/admin/academic/schedules';

    private const PUBLIC = '/informasi/akademis';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_rollover_preserves_schedules_promotes_cohorts_and_starts_each_term_clean(): void
    {
        $ganjil = $this->term();
        $workspace = $this->open($ganjil, 5, 'S5C');
        $this->post($workspace, ['rows' => [$this->schedule()]])->assertSessionHasNoErrors();
        $this->get(self::ADMIN)->assertSee('Semester 1 → 2, 3 → 4, 5 → 6, dan 7 → 8.');

        $genap = $this->rollover($ganjil, 'genap', '2026/2027');
        $this->assertDatabaseCount('academic_schedules', 1);
        $this->get($workspace)->assertOk()->assertSee('Periode arsip')->assertSee('Basis Data')->assertDontSee('Simpan Semua Jadwal Kelas');
        $this->from(self::ADMIN)->post(self::SCHEDULES.'/rollover', [
            'term_id' => $ganjil, 'rollover_confirmed' => '1', 'rollover_confirmation_phrase' => 'GANTI PERIODE',
        ])->assertSessionHasErrorsIn('rollover', 'term_id');
        $this->assertDatabaseCount('academic_terms', 2);

        $map = $this->map($genap);
        $this->assertSame([2, 4, 6, 8], array_keys($map));
        $this->assertSame(['S6A', 'S6B', 'S6C'], array_slice($map[6], 9));
        $this->assertSame(['S8A', 'S8B'], array_slice($map[8], 9));
        $this->get($this->open($genap, 6, 'S6C'))->assertSee('Belum ada jadwal untuk kelas ini.');
        $this->post($this->open($genap, 8, 'R8A'), ['rows' => [$this->schedule()]])->assertSessionHasNoErrors();
        $this->get(self::ADMIN)->assertSee('Semester 8 lulus. Semester 2 → 3, 4 → 5, dan 6 → 7. Semester 1 baru dibuka.');

        $newGanjil = $this->rollover($genap, 'ganjil', '2027/2028');
        $map = $this->map($newGanjil);
        $this->assertSame([1, 3, 5, 7], array_keys($map));
        $this->assertSame(['R1A', 'R1B', 'R1C', 'R1D', 'R1E', 'R1F', 'R1G', 'R1H', 'R1I', 'S1A', 'S1B'], $map[1]);
        $this->assertSame(['S5A', 'S5B'], array_slice($map[5], 9));
        $this->assertSame(['S7A', 'S7B', 'S7C'], array_slice($map[7], 9));
        $this->assertDatabaseCount('academic_schedules', 2);
        $this->get($this->open($newGanjil, 7, 'S7C'))->assertSee('Belum ada jadwal untuk kelas ini.');
        $this->from(self::ADMIN)->post(self::SCHEDULES.'/workspace', [
            'term_id' => $newGanjil, 'semester' => 8, 'code' => 'R8A',
        ])->assertSessionHasErrorsIn('workspace', 'code');
    }

    public function test_workspace_saves_missing_sks_with_a_reminder_and_keeps_zero(): void
    {
        $workspace = $this->open($this->term(), 5, 'R5G');
        $reminder = 'Jadwal tersimpan. Pengingat: 2 mata kuliah belum memiliki jumlah SKS.';
        $this->post($workspace, ['rows' => [
            $this->schedule(),
            array_replace($this->schedule(), ['course_name' => 'Jaringan', 'weekday' => 'Selasa', 'sks' => '']),
            array_replace($this->schedule(), ['course_name' => 'Algoritma', 'weekday' => 'Rabu', 'sks' => 0]),
        ]])->assertRedirect($workspace)->assertSessionHasNoErrors()->assertSessionHas('reminder', $reminder);
        $this->get($workspace)->assertSee($reminder)->assertSeeTextInOrder(['Mata Kuliah', 'Hari & Waktu']);
        $this->assertDatabaseHas('academic_schedules', ['course_name' => 'Basis Data', 'sks' => null]);
        $this->assertDatabaseHas('academic_schedules', ['course_name' => 'Jaringan', 'sks' => null]);
        $this->assertDatabaseHas('academic_schedules', ['course_name' => 'Algoritma', 'sks' => 0]);
    }

    public function test_json_overwrite_updates_the_existing_row_and_skip_keeps_it(): void
    {
        $term = $this->term();
        $workspace = $this->open($term, 5, 'S5C');
        $this->post($workspace, ['rows' => [array_replace($this->schedule(), [
            'course_code' => 'SI101', 'sks' => 3, 'dates_before' => '2026-12-07',
        ])]])->assertSessionHasNoErrors();
        $id = DB::table('academic_schedules')->value('id');
        $row = [
            'kode_mata_kuliah' => 'SI101', 'mata_kuliah' => 'Basis Data Lanjut', 'dosen' => 'Dosen Baru',
            'ruang' => 'Lab 3', 'sks' => null, 'jenis' => 'praktikum',
            'hari' => 'Senin', 'jam_mulai' => '10:00', 'jam_selesai' => '11:30',
        ];
        $payload = [
            'import_term_id' => $term,
            'json' => json_encode(['kelas' => 'S5C', 'jadwal' => [$row]], JSON_THROW_ON_ERROR),
        ];

        $this->post(self::SCHEDULES.'/import', $payload)->assertSessionHas('scheduleImportReport.skipped', 1);
        $this->assertDatabaseHas('academic_schedules', ['id' => $id, 'course_name' => 'Basis Data', 'sks' => 3]);

        $this->post(self::SCHEDULES.'/import', $payload + ['conflict_mode' => 'overwrite'])
            ->assertSessionHas('scheduleImportReport.saved', 0)
            ->assertSessionHas('scheduleImportReport.updated', 1)
            ->assertSessionHas('scheduleImportReport.skipped', 0);
        $this->get(self::ADMIN.'?panel=import')->assertSee('0 jadwal disimpan · 1 diperbarui · 0 dilewati')
            ->assertSee('Pengingat: 1 mata kuliah belum memiliki jumlah SKS.');
        $this->assertDatabaseCount('academic_schedules', 1);
        $this->assertDatabaseHas('academic_schedules', [
            'id' => $id, 'course_name' => 'Basis Data Lanjut', 'lecturer' => 'Dosen Baru', 'room' => 'Lab 3',
            'sks' => null, 'type' => 'praktikum', 'starts_at' => '10:00', 'ends_at' => '11:30',
        ]);
        $this->assertDatabaseHas('academic_schedule_dates', ['schedule_id' => $id, 'meeting_date' => '2026-12-07']);

        unset($row['kode_mata_kuliah'], $row['sks']);
        $row['mata_kuliah'] = 'Praktikum Basis Data';
        $row['jam_mulai'] = '10:30';
        $payload['json'] = json_encode(['kelas' => 'S5C', 'jadwal' => [$row]], JSON_THROW_ON_ERROR);
        $this->post(self::SCHEDULES.'/import', $payload + ['conflict_mode' => 'overwrite'])
            ->assertSessionHas('scheduleImportReport.updated', 1)
            ->assertSessionHas('scheduleImportReport.missing_sks', 1);
        $this->assertDatabaseHas('academic_schedules', ['id' => $id, 'course_name' => 'Praktikum Basis Data', 'sks' => null]);
    }

    public function test_public_dropdowns_follow_the_active_period_even_with_no_schedules(): void
    {
        $ganjil = $this->term();
        $this->get(self::PUBLIC)->assertOk()->assertViewHas('scheduleClasses', fn ($classes) =>
            array_keys($classes) === [1, 3, 5, 7] && count($classes[5]) === 12 && $classes[5][11] === 'S5C'
        )->assertSee('S5C');

        $this->rollover($ganjil, 'genap', '2026/2027');
        $this->get(self::PUBLIC)->assertOk()->assertViewHas('scheduleClasses', fn ($classes) =>
            array_keys($classes) === [2, 4, 6, 8] && $classes[2][0] === 'R2A' && $classes[6][11] === 'S6C'
        )->assertSee('S6C')->assertDontSee('S5C')->assertSee('Cari mata kuliah atau dosen');
    }

    private function term(): int
    {
        return DB::table('academic_terms')->insertGetId([
            'academic_year' => '2026/2027', 'term' => 'ganjil', 'published_at' => now(),
        ]);
    }

    private function open(int $term, int $semester, string $code): string
    {
        $response = $this->post(self::SCHEDULES.'/workspace', ['term_id' => $term, 'semester' => $semester, 'code' => $code])
            ->assertSessionHasNoErrors();
        $id = DB::table('academic_classes')->where(['term_id' => $term, 'semester' => $semester, 'code' => $code])->value('id');
        $url = self::SCHEDULES.'/workspace/'.$id;
        $response->assertRedirect($url);

        return $url;
    }

    private function rollover(int $term, string $next, string $year): int
    {
        $this->post(self::SCHEDULES.'/rollover', [
            'term_id' => $term, 'rollover_confirmed' => '1', 'rollover_confirmation_phrase' => 'GANTI PERIODE',
        ])->assertRedirect(self::ADMIN)->assertSessionHasNoErrors();
        $this->assertNotNull(DB::table('academic_terms')->where('id', $term)->value('schedule_archived_at'));
        $id = DB::table('academic_terms')->where(['term' => $next, 'academic_year' => $year])->value('id');
        $this->assertNotNull($id);

        return $id;
    }

    private function map(int $term): array
    {
        return json_decode(DB::table('academic_terms')->where('id', $term)->value('cohort_classes'), true, flags: JSON_THROW_ON_ERROR);
    }

    private function schedule(): array
    {
        return ['type' => 'kuliah', 'course_name' => 'Basis Data', 'weekday' => 'Senin', 'starts_at' => '08:00', 'ends_at' => '09:30'];
    }
}
