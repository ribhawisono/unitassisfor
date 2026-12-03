<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\User;
use App\Services\AdminTableActivity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AdminActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_changes_are_attributed_and_filterable(): void
    {
        $fields = ['title' => 'Draf', 'author_name' => 'Admin', 'author_npm' => 'ADMIN',
            'content' => 'Isi', 'photo_primary' => 'articles/test.png', 'status' => 'draft'];
        Article::create($fields + ['slug' => 'tamu']);
        $this->assertDatabaseCount('admin_activity_logs', 0);
        $this->get('/admin/activity-logs')->assertRedirect();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'name' => 'Ayu']));
        $article = Article::create($fields + ['slug' => 'draf']);
        $article->update(['title' => 'Judul baru']);
        $article->update(['title' => ' Judul baru ', 'status' => 'published']);
        $article->update(['title' => 'Judul baru']);
        $article->delete();
        $logs = AdminActivityLog::orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'approved', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame(['title' => ['old' => 'Draf', 'new' => 'Judul baru']], $logs[1]->changes);
        $this->assertSame(['status' => ['old' => 'draft', 'new' => 'published']], $logs[2]->changes);
        $this->assertSame('Admin', $logs[0]->actor_role);
        $this->get('/admin/activity-logs?q=Ayu&action=approved&module=Artikel')->assertOk()
            ->assertViewHas('logs', fn ($rows) => $rows->total() === 1)
            ->assertSee('Judul baru')->assertSee('WIB')->assertSee('ACC / Publish');
    }

    public function test_history_lists_predefined_and_recorded_features_and_formats_diff_dates(): void
    {
        $this->entry();
        AdminActivityLog::record('updated', 'Artikel', 'Terbit', changes: [
            'published_at' => ['old' => '2026-12-03T15:20:42.000000Z', 'new' => '2026-12-04T01:10:00+07:00'],
            'dates' => ['old' => null, 'new' => ['2026-12-03']],
        ]);
        $this->get('/admin/activity-logs')->assertOk()
            ->assertSee('Fitur / Menu')->assertSee('Semua fitur')
            ->assertViewHas('features', fn ($features) => $features->all() === [
                'Artikel', 'Event', 'Pengurus', 'Periode', 'Jadwal', 'Modul Akademik', 'Aspirasi', 'Pengaturan', 'Sistem',
            ])
            ->assertSee('Waktu Publikasi')->assertSee('Sebelum: 03 Dec 2026, 22:20 WIB')
            ->assertSee('Sesudah: 04 Dec 2026, 01:10 WIB')->assertSee('["03 Dec 2026"]');
    }

    public function test_table_updates_ignore_trimmed_matches_and_keep_actual_changes(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $old = (object) ['id' => 1, 'title' => 'Jadwal', 'is_published' => 0];
        $new = clone $old;
        $new->title = ' Jadwal ';
        AdminTableActivity::record('schedules', 'Jadwal', $old, $new);
        $this->assertDatabaseCount('admin_activity_logs', 0);
        $new->is_published = 1;
        AdminTableActivity::record('schedules', 'Jadwal', $old, $new);
        $this->assertSame(['is_published' => ['old' => 0, 'new' => 1]], AdminActivityLog::sole()->changes);
    }

    public function test_audit_entry_rejects_updates(): void
    {
        $this->expectException(LogicException::class);
        $this->entry()->update(['actor_name' => 'Berubah']);
    }

    public function test_audit_entry_rejects_deletes(): void
    {
        $this->expectException(LogicException::class);
        $this->entry()->delete();
    }

    private function entry(): AdminActivityLog
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        AdminActivityLog::record('restored', 'Sistem', 'Snapshot konten');

        return AdminActivityLog::sole();
    }
}
