<?php

namespace Tests\Feature;

use App\Models\ExamSchedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ExamScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function document(): array
    {
        return ['jenis_ujian' => 'UAS', 'tahun_akademik' => '2026/2027', 'semester' => 'Gasal',
            'jadwal' => [['kategori_kelas' => 'Reguler', 'mata_kuliah' => 'Audit Sistem Informasi',
                'kdmk' => 'KB33B783', 'tanggal' => '2027-01-06']]];
    }

    public function test_text_and_file_import_replace_atomically_and_log_activity(): void
    {
        $post = route('admin.exams.import');
        $data = $this->document();
        $this->post($post)->assertRedirect();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post($post, ['json' => json_encode($data)])->assertSessionHasNoErrors();
        $data['jadwal'][0]['ruang'] = '6.3-3 (30)';
        $this->post($post, ['file' => UploadedFile::fake()->createWithContent('uas.json', json_encode($data)),
            'replace_existing' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('exam_schedules', 1);
        $this->assertDatabaseCount('admin_activity_logs', 2);
        $data['jadwal'][] = ['tanggal' => 'salah'];
        $this->post($post, ['json' => json_encode($data), 'replace_existing' => 1])->assertSessionHasErrors();
        $this->assertDatabaseHas('exam_schedules', ['ruang' => '6.3-3 (30)']);
        $this->get(route('admin.exams'))->assertOk()->assertSee('KB33B783');
    }

    public function test_exam_pagination_renders_indonesian_labels_and_preserves_the_filter(): void
    {
        app()->setLocale('id');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $document = $this->document();
        $document['jadwal'] = array_map(
            fn ($number) => array_replace($document['jadwal'][0], ['mata_kuliah' => 'Kuliah '.$number]),
            range(1, 31)
        );
        $this->post(route('admin.exams.import'), ['json' => json_encode($document)])->assertSessionHasNoErrors();
        $this->get(route('admin.exams', ['jenis' => 'UAS']))
            ->assertOk()->assertSee('Sebelumnya')->assertSee('Berikutnya')
            ->assertSee('Navigasi halaman')->assertSee('Menampilkan')
            ->assertSee('jenis=UAS&amp;page=2', false)->assertDontSee('pagination.');
    }

    public function test_replacing_evening_schedule_preserves_regular_courses_and_both_class_views(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $data = $this->document();
        $evening = ['kategori_kelas' => 'Sore (Karyawan A)', 'mata_kuliah' => 'Audit Sore'] + $data['jadwal'][0];
        $data['jadwal'][] = $evening;
        $post = route('admin.exams.import');
        $this->post($post, ['json' => json_encode($data)])->assertSessionHasNoErrors();
        ExamSchedule::where('kategori_kelas', 'Sore (Karyawan A)')->update(['kategori_kelas' => ' SORE (Karyawan A) ']);
        $data['jadwal'] = [['kategori_kelas' => ' sore (KARYAWAN A) ', 'mata_kuliah' => 'Kerja Praktek (KP)', 'tanggal' => null] + $evening];
        $this->post($post, ['json' => json_encode($data), 'replace_existing' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('exam_schedules', 2);
        $this->assertDatabaseMissing('exam_schedules', ['mata_kuliah' => 'Audit Sore']);
        foreach (['Reguler' => 'Audit Sistem Informasi', 'Sore (Karyawan A)' => 'Kerja Praktek (KP)'] as $class => $course) {
            $this->get(route('exam.public', ['tab' => 'jadwal-ujian', 'jenis' => 'UAS', 'kelas' => ' '.strtoupper($class).' ']))
                ->assertOk()->assertViewHas('examClass', $class)->assertSee($course)
                ->assertViewHas('examCatalog', fn ($catalog) => $catalog['UAS']['rows']->where('kelas', $class)->pluck('course')->values()->all() === [$course]);
        }
    }

    public function test_manual_store_update_and_destroy_are_validated_and_logged(): void
    {
        $document = $this->document();
        $row = array_pop($document['jadwal']);
        unset($document['jadwal']);
        $fields = $document + $row + ['prodi' => 'Sistem Informasi', 'metode' => 'Luring'];
        $store = route('admin.exams.store');
        $this->post($store, $fields)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post($store, ['jenis_ujian' => 'X'] + $fields)->assertSessionHasErrorsIn('examCreate', 'jenis_ujian');
        $this->post($store, $fields)->assertSessionHasNoErrors();
        $exam = ExamSchedule::sole();
        $this->assertDatabaseHas('admin_activity_logs', ['action'=>'created', 'subject_id'=>$exam->id, 'module'=>'Jadwal Ujian']);
        $update = route('admin.exams.update', $exam);
        $this->from(route('admin.exams'))->put($update, ['tanggal'=>'salah'] + $fields)
            ->assertSessionHasErrorsIn('examEdit'.$exam->id, 'tanggal');
        $this->get(route('admin.exams'))->assertOk()->assertSee('Gunakan format');
        $this->put($update, ['metode'=>'Daring', 'ruang'=>'DARING'] + $fields)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('exam_schedules', ['id'=>$exam->id, 'metode'=>'Daring', 'ruang'=>'DARING']);
        $this->assertDatabaseHas('admin_activity_logs', ['action'=>'updated', 'subject_id'=>$exam->id]);
        $this->delete(route('admin.exams.destroy', $exam))->assertRedirect();
        $this->assertDatabaseMissing('exam_schedules', ['id'=>$exam->id]);
        $this->assertDatabaseHas('admin_activity_logs', ['action'=>'deleted', 'subject_id'=>$exam->id]);
        $this->assertDatabaseCount('admin_activity_logs', 3);
    }

    public function test_import_resolves_course_semesters_for_the_dropdown(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $doc = $this->document();
        $titles = [1 => 'Konsep Sistem Informasi #)', 5 => 'Tata Kelola Teknologi Informasi +)', 7 => 'Sistem Informasi Geografis (SIG)'];
        $doc['jadwal'] = [];
        foreach ($titles as $title) {
            $doc['jadwal'][] = ['kategori_kelas' => 'Reguler', 'mata_kuliah' => $title, 'kdmk' => 'X'];
        }
        $this->post(route('admin.exams.import'), ['json' => json_encode($doc)])->assertSessionHasNoErrors();
        foreach ($titles as $semester => $title) {
            $this->assertDatabaseHas('exam_schedules', ['mata_kuliah' => $title, 'semester' => $semester]);
        }
        ExamSchedule::query()->update(['semester' => null]);
        $this->get(route('exam.public', ['tab' => 'jadwal-ujian']))->assertOk()->assertSee('Semua Semester')
            ->assertViewHas('examCatalog', fn ($catalog) => $catalog['UAS']['rows']->pluck('semester')->sort()->values()->all() === [1, 5, 7]);
    }

    public function test_displayed_template_can_be_imported_without_editing(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $page = $this->get(route('admin.exams'))->assertOk()->assertSee('Salin Template JSON');
        $dom = new \DOMDocument();
        $dom->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $template = (new \DOMXPath($dom))->query('//code[@x-ref="template"]')->item(0)->textContent;
        $this->post(route('admin.exams.import'), ['json'=>$template])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('exam_schedules', 2);
        foreach (['Luring', 'Daring'] as $method) {
            $this->assertDatabaseHas('exam_schedules', ['metode'=>$method]);
        }
    }

    public function test_undated_exams_distinguish_weekday_pending_date_and_separate_arrangements(): void
    {
        $document = $this->document();
        $document['jadwal'] = [];
        foreach ([['Luring', 'Senin'], ['Daring', null], ['Jadwal Tersendiri', 'Rabu']] as [$method, $day]) {
            $document['jadwal'][] = [
                'kategori_kelas' => 'Reguler', 'mata_kuliah' => $method, 'kdmk' => 'SI',
                'metode' => $method, 'hari' => $day, 'tanggal' => null,
            ];
        }
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('admin.exams.import'), ['json' => json_encode($document)])->assertSessionHasNoErrors();
        $catalog = $this->get(route('exam.public'))->assertOk()->viewData('examCatalog');
        $rows = $catalog['UAS']['rows']->keyBy('method');
        foreach (['Luring' => 'Senin', 'Daring' => 'Tanggal belum tersedia', 'Jadwal Tersendiri' => 'Jadwal Tersendiri'] as $method => $day) {
            $this->assertSame($day, $rows[$method]['day']);
            $this->assertSame($method === 'Jadwal Tersendiri', $rows[$method]['separate']);
        }
    }

    public function test_public_schedule_and_server_rendered_share_preview(): void
    {
        $doc = $this->document();
        $row = array_pop($doc['jadwal']);
        unset($doc['jadwal']);
        $doc['exam_period'] = $doc['semester'];
        unset($doc['semester']);
        ExamSchedule::create($doc + $row);
        $url = route('exam.public', ['tab' => 'jadwal-ujian', 'jenis' => 'UAS', 'kelas' => 'Reguler']);
        $this->get($url)->assertOk()->assertSee('Salin Link Jadwal')->assertSee('Audit Sistem Informasi')
            ->assertSee('Rabu, 6 Januari 2027')->assertSee('property="og:title" content="Jadwal UAS Gasal 2026/2027 (Reguler)', false)
            ->assertSee('property="og:url" content="'.e($url).'"', false)->assertSee('property="og:description"', false);
    }
}
