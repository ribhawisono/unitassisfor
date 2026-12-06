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

    public function test_public_schedule_and_server_rendered_share_preview(): void
    {
        $doc = $this->document();
        $row = array_pop($doc['jadwal']);
        unset($doc['jadwal']);
        ExamSchedule::create($doc + $row);
        $url = route('exam.public', ['tab' => 'jadwal-ujian', 'jenis' => 'UAS', 'kelas' => 'Reguler']);
        $this->get($url)->assertOk()->assertSee('Salin Link Jadwal')->assertSee('Audit Sistem Informasi')
            ->assertSee('Rabu, 6 Januari 2027')->assertSee('property="og:title" content="Jadwal UAS Gasal 2026/2027 (Reguler)', false)
            ->assertSee('property="og:url" content="'.e($url).'"', false)->assertSee('property="og:description"', false);
    }
}
