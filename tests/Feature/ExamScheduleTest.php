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
