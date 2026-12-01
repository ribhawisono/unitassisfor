<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Release361Test extends TestCase
{
    use RefreshDatabase;

    private const ADMIN = '/admin/akademik';

    private const PUBLIC = '/informasi/akademis';

    private const SCHEDULES = '/admin/academic/schedules';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_rollover_requires_acknowledgment_and_the_exact_phrase(): void
    {
        $ganjil = $this->term();
        $url = self::SCHEDULES.'/rollover';
        $confirmed = ['term_id' => $ganjil, 'rollover_confirmed' => '1'];

        $this->get(self::ADMIN)->assertOk()
            ->assertSee('Semester 1 → 2, 3 → 4, 5 → 6, dan 7 → 8.')
            ->assertSee('Semester 8 lulus.')
            ->assertSee('Jadwal lama otomatis tersimpan dan tidak dihapus.')
            ->assertSee('Ketik GANTI PERIODE untuk mengonfirmasi');

        $this->from(self::ADMIN)->post($url, $confirmed)->assertSessionHasErrorsIn('rollover', 'rollover_confirmation_phrase');
        foreach (['GANTI SEMESTER', 'ganti periode', 'GANTI PERIODE '] as $phrase) {
            $this->post($url, $confirmed + ['rollover_confirmation_phrase' => $phrase])
                ->assertSessionHasErrorsIn('rollover', 'rollover_confirmation_phrase');
        }
        $this->post($url, ['term_id' => $ganjil, 'rollover_confirmation_phrase' => 'GANTI PERIODE'])
            ->assertSessionHasErrorsIn('rollover', 'rollover_confirmed');

        $this->assertDatabaseCount('academic_terms', 1);
        $this->assertDatabaseHas('academic_terms', ['id' => $ganjil, 'schedule_archived_at' => null]);
        $this->rollover($ganjil);
        $this->get(self::ADMIN)->assertSee('Tahun akademik berubah dari 2026/2027 menjadi 2027/2028.');
    }

    public function test_archive_tab_lists_saved_schedules_and_filters_by_semester_and_class(): void
    {
        $ganjil = $this->term();
        $this->get(self::ADMIN.'?panel=archive')->assertOk()->assertSee('Belum ada periode yang diarsipkan.');

        $class = $this->saveSchedule($ganjil, 5, 'S5C', 'Basis Data Arsip');
        $this->saveSchedule($ganjil, 5, 'R5A', 'Statistika Arsip');
        $this->saveSchedule($ganjil, 3, 'R3A', 'Algoritma Arsip');
        $genap = $this->rollover($ganjil);
        $this->saveSchedule($genap, 6, 'S6C', 'Jaringan Aktif');

        $archive = self::ADMIN.'?panel=archive&period='.$ganjil;
        $this->get($archive)->assertOk()
            ->assertSeeTextInOrder(['Mata Kuliah', 'Kelas', 'Hari & Waktu', 'Dosen', 'Ruang', 'SKS', 'Jenis'])
            ->assertSee('Basis Data Arsip')->assertSee('Statistika Arsip')->assertSee('Algoritma Arsip')
            ->assertSee('Dosen Arsip')->assertSee('Lab 4')->assertSee('08:00–09:30')
            ->assertSee('Pulihkan Periode Ini')
            ->assertDontSee('Jaringan Aktif')->assertDontSee('Simpan Semua Jadwal Kelas');

        $this->get($archive.'&archive_semester=5')->assertOk()
            ->assertSee('Basis Data Arsip')->assertSee('Statistika Arsip')->assertDontSee('Algoritma Arsip');
        $this->get($archive.'&archive_semester=5&archive_class='.$class)->assertOk()
            ->assertSee('Basis Data Arsip')->assertDontSee('Statistika Arsip');
        $this->get(self::ADMIN.'?panel=archive&period='.$genap)->assertNotFound();
    }

    public function test_restore_swaps_two_periods_and_restores_the_original_cohort_map_and_schedules(): void
    {
        $ganjil = $this->term();
        $this->saveSchedule($ganjil, 5, 'S5C', 'Basis Data Lama');
        $genap = $this->rollover($ganjil);
        $class = $this->saveSchedule($genap, 6, 'S6C', 'Jaringan Genap');
        $newGanjil = $this->rollover($genap);
        $this->saveSchedule($newGanjil, 7, 'S7C', 'Algoritma Ganjil Baru');

        $archive = self::ADMIN.'?panel=archive&period='.$genap;
        $restore = self::SCHEDULES.'/archive/'.$genap.'/restore';
        $map = DB::table('academic_terms')->where('id', $genap)->value('cohort_classes');

        $this->from($archive)->post($restore, ['term_id' => $newGanjil])
            ->assertSessionHasErrorsIn('restore', 'restore_confirmed');
        $this->post($restore, ['term_id' => $ganjil, 'restore_confirmed' => '1'])
            ->assertSessionHasErrorsIn('restore', 'term_id');
        $this->post($restore, ['term_id' => $newGanjil, 'restore_confirmed' => '1'])
            ->assertRedirect(self::ADMIN)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('academic_terms', ['id' => $genap, 'cohort_classes' => $map, 'schedule_archived_at' => null]);
        $this->assertNotNull(DB::table('academic_terms')->where('id', $newGanjil)->value('schedule_archived_at'));
        $this->assertDatabaseCount('academic_schedules', 3);
        $this->get(self::ADMIN)->assertSee('Semester Aktif · Genap')->assertSee('S6C')->assertDontSee('S7C');
        $this->post(self::SCHEDULES.'/workspace', ['term_id' => $genap, 'semester' => 6, 'code' => 'S6C'])
            ->assertRedirect(self::SCHEDULES.'/workspace/'.$class);
        $this->get(self::SCHEDULES.'/workspace/'.$class)->assertSee('Jaringan Genap')->assertSee('Simpan Semua Jadwal Kelas');
        $this->get(self::PUBLIC)->assertOk()->assertSee('Jaringan Genap')->assertSee('S6C')
            ->assertDontSee('Basis Data Lama')->assertDontSee('Algoritma Ganjil Baru');
        $this->get(self::ADMIN.'?panel=archive&period='.$newGanjil)->assertOk()
            ->assertSee('Algoritma Ganjil Baru')->assertDontSee('Jaringan Genap');
        $this->get($archive)->assertNotFound();
    }

    public function test_restore_can_recover_an_archive_when_no_period_is_active(): void
    {
        $ganjil = $this->term();
        $this->saveSchedule($ganjil, 5, 'S5C', 'Jadwal Pemulihan');
        $genap = $this->rollover($ganjil);
        DB::table('academic_terms')->where('id', $genap)->update(['schedule_archived_at' => now()]);

        $this->post(self::SCHEDULES.'/archive/'.$ganjil.'/restore', ['restore_confirmed' => '1'])
            ->assertRedirect(self::ADMIN)->assertSessionHasNoErrors();

        $this->assertDatabaseHas('academic_terms', ['id' => $ganjil, 'schedule_archived_at' => null]);
        $this->get(self::PUBLIC)->assertSee('Jadwal Pemulihan');
    }

    private function term(): int
    {
        return DB::table('academic_terms')->insertGetId([
            'academic_year' => '2026/2027', 'term' => 'ganjil', 'published_at' => now(),
        ]);
    }

    private function rollover(int $termId): int
    {
        $this->post(self::SCHEDULES.'/rollover', [
            'term_id' => $termId,
            'rollover_confirmed' => '1',
            'rollover_confirmation_phrase' => 'GANTI PERIODE',
        ])->assertSessionHasNoErrors();

        return DB::table('academic_terms')->whereNull('schedule_archived_at')->value('id');
    }

    private function saveSchedule(int $termId, int $semester, string $code, string $course): int
    {
        $this->post(self::SCHEDULES.'/workspace', ['term_id' => $termId, 'semester' => $semester, 'code' => $code])
            ->assertSessionHasNoErrors();
        $class = DB::table('academic_classes')->where(['term_id' => $termId, 'semester' => $semester, 'code' => $code])->value('id');
        $this->post(self::SCHEDULES.'/workspace/'.$class, ['rows' => [[
            'type' => 'kuliah', 'course_name' => $course, 'weekday' => 'Senin', 'starts_at' => '08:00', 'ends_at' => '09:30',
            'lecturer' => 'Dosen Arsip', 'room' => 'Lab 4', 'sks' => 3,
        ]]])->assertSessionHasNoErrors();

        return $class;
    }
}
