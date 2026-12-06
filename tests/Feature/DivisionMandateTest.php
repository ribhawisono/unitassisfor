<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Division;
use App\Models\User;
use App\Services\ContentSnapshot;
use Database\Seeders\DivisionMandates;
use Database\Seeders\StructureSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DivisionMandateTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_divisions_list_their_mandates_and_archives_have_none(): void
    {
        $this->seed(StructureSeeder::class);
        $page = $this->get('/about/struktural?periode=2025-2026')->assertOk();
        $doc = new DOMDocument();
        $doc->loadHTML('<?xml encoding="utf-8" ?>'.$page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($doc);
        $current = $xpath->query("//div[@x-show=\"selectedPeriod === '2025-2026'\"]");
        $this->assertSame(1, $current->length);
        $this->assertSame(3, $xpath->query('.//section[h2]/ul', $current->item(0))->length);
        foreach (DivisionMandates::DEFAULTS as $data) {
            $section = $xpath->query('.//section[h2="'.$data['full_name'].'"]', $current->item(0));
            $this->assertSame(1, $section->length);
            $list = $xpath->query('./ul/li', $section->item(0));
            $this->assertSame(explode("\n", $data['tupoksi']), array_map(fn ($li) => $li->textContent, iterator_to_array($list)));
        }

        $page = $this->get('/about/struktural?periode=2024-2025')->assertOk();
        $doc->loadHTML('<?xml encoding="utf-8" ?>'.$page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($doc);
        $archive = $xpath->query("//div[@x-show=\"selectedPeriod === '2024-2025'\"]");
        $this->assertSame(1, $archive->length);
        $this->assertStringContainsString('M. Roihan Hidayatullah', $archive->item(0)->textContent);
        foreach (DivisionMandates::DEFAULTS as $data) {
            $this->assertSame(0, $xpath->query('.//section[h2="'.$data['full_name'].'"]', $archive->item(0))->length);
        }
        $psdm = Division::whereSlug('psdm')->firstOrFail();
        $psdm->update(['full_name' => 'Nama pilihan admin', 'tupoksi' => null]);
        DivisionMandates::backfill();
        $this->assertSame('Nama pilihan admin', $psdm->refresh()->full_name);
        $this->assertSame(DivisionMandates::DEFAULTS['psdm']['tupoksi'], $psdm->tupoksi);
        $this->assertNull(Division::whereSlug('psdm-24')->firstOrFail()->full_name);
    }

    public function test_editor_validates_authorizes_and_records_one_field_diff(): void
    {
        $division = Division::create(['slug' => 'komwira', 'name' => 'KOMWIRA']);
        $archive = Division::create(['slug' => 'komwira-24', 'name' => 'Kewirausahaan']);
        $url = route('admin.divisions.mandate', $division);
        $data = ['full_name' => 'Nama lengkap', 'tupoksi' => " Satu, dua.\r\n\r Tiga. \n"];
        $this->put($url, $data)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => false]))->put($url, $data)->assertForbidden();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->put(route('admin.divisions.mandate', $archive), $data)->assertNotFound();
        $this->from('/admin/periods')->put($url, ['full_name' => 'Judul uji', 'tupoksi' => ''])
            ->assertSessionHasErrors('tupoksi', null, 'mandate'.$division->id);
        $this->get('/admin/periods')->assertOk()->assertSee('Judul uji')->assertSee('Tupoksi wajib diisi.');
        $this->put($url, $data)->assertSessionHas('success');
        $this->assertSame("Satu, dua.\nTiga.", $division->refresh()->tupoksi);
        $log = AdminActivityLog::sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Divisi', $log->module);
        $this->assertSame(['old' => null, 'new' => $division->tupoksi], $log->changes['tupoksi']);
        $this->put($url, $data)->assertSessionHas('success', 'Tidak ada perubahan.');
        $this->assertDatabaseCount('admin_activity_logs', 1);
    }

    public function test_current_and_legacy_snapshots_restore_division_metadata(): void
    {
        $directory = sys_get_temp_dir().'/division-test-'.Str::uuid();
        $path = $directory.'/content_snapshot.json';
        config(['content.snapshot_path' => $path]);
        $division = Division::create(['slug' => 'psdm', 'name' => 'PSDM'] + DivisionMandates::DEFAULTS['psdm']);
        $service = app(ContentSnapshot::class);
        try {
            $service->export($path, 'all');
            $snapshot = json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame($division->tupoksi, $snapshot['divisions'][0]['tupoksi']);
            $division->update(['full_name' => 'Nama sementara', 'tupoksi' => 'Tugas sementara']);
            $service->restore();
            $this->assertSame(DivisionMandates::DEFAULTS['psdm']['full_name'], $division->refresh()->full_name);
            $this->assertSame(DivisionMandates::DEFAULTS['psdm']['tupoksi'], $division->tupoksi);
            unset($snapshot['divisions'][0]['full_name'], $snapshot['divisions'][0]['tupoksi']);
            $legacyDivision = $snapshot['divisions'][0];
            $legacyDivision['id']++;
            $legacyDivision['slug'] = 'komwira';
            $legacyDivision['name'] = 'KOMWIRA';
            $snapshot['divisions'][] = $legacyDivision;
            $snapshot['meta']['counts']['divisions']++;
            File::put($path, json_encode($snapshot, JSON_THROW_ON_ERROR));
            $division->update(['tupoksi' => 'Tugas terbaru']);
            $service->restore();
            $this->assertSame('Tugas terbaru', $division->refresh()->tupoksi);
            $this->assertDatabaseHas('divisions', ['slug' => 'komwira'] + DivisionMandates::DEFAULTS['komwira']);
        } finally {
            File::deleteDirectory($directory);
        }
    }
}
