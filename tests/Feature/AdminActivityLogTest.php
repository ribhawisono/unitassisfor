<?php

namespace Tests\Feature;

use App\Models\AdminActivityLog;
use App\Models\Article;
use App\Models\User;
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
        $article->update(['status' => 'published']);
        $article->delete();
        $logs = AdminActivityLog::orderBy('id')->get();
        $this->assertSame(['created', 'updated', 'approved', 'deleted'], $logs->pluck('action')->all());
        $this->assertSame(['title' => ['old' => 'Draf', 'new' => 'Judul baru']], $logs[1]->changes);
        $this->assertSame('published', $logs[2]->changes['status']['new']);
        $this->assertSame('Admin', $logs[0]->actor_role);
        $this->get('/admin/activity-logs?q=Ayu&action=approved&module=Artikel')->assertOk()
            ->assertViewHas('logs', fn ($rows) => $rows->total() === 1)
            ->assertSee('Judul baru')->assertSee('WIB')->assertSee('ACC / Publish');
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
