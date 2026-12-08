<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContentArchiveTest extends TestCase
{
    use RefreshDatabase;

    public static function publications(): array
    {
        return [
            ['articles', 'published', '2025-04-07 13:14:57'],
            ['articles', 'published', null],
            ['events', 'scheduled', '2025-04-07 13:14:57'],
            ['events', 'published', null],
        ];
    }

    #[DataProvider('publications')]
    public function test_archive_and_republish_preserve_the_original_publication_date(string $kind, string $status, ?string $publishedAt): void
    {
        $article = $kind === 'articles';
        $record = $article
            ? new Article(['content' => 'Konten', 'author_name' => 'Editor', 'author_npm' => 'Admin', 'photo_primary' => 'arsip.jpg'])
            : new Event(['category' => 'Seminar', 'date' => '2025-04-08', 'date_label' => '8 April', 'description' => 'Seminar']);
        $record->fill(['title' => 'Simposium Pengarsipan', 'slug' => 'simposium-pengarsipan', 'excerpt' => 'Ringkasan', 'status' => $status, 'published_at' => $publishedAt]);
        $record->created_at = '2025-04-01 12:11:59';
        $record->save();
        $list = $article ? '/blog' : '/events';
        $detail = $list.'/'.$record->slug;
        $admin = User::factory()->create(['is_admin' => true]);
        $action = fn ($name) => route('admin.publication.change', [$kind, $record->id, $name]);

        $this->get($detail)->assertOk();
        $this->actingAs($admin)->patch($action('archive'))->assertRedirect();
        $this->assertDatabaseHas($kind, ['id' => $record->id, 'status' => 'archived', 'published_at' => $publishedAt]);
        $this->patch($action('archive'))->assertConflict();
        $this->get($detail)->assertNotFound();
        $this->get($list.'?q=Pengarsipan')->assertOk()->assertDontSee($record->title);
        $this->get('/')->assertOk()->assertDontSee($record->title);
        $this->get(route('admin.'.$kind, ['status' => 'archived']))->assertOk()->assertSee($record->title)->assertSee('Publish Lagi');

        $this->patch($action('republish'))->assertRedirect();
        $this->assertDatabaseHas($kind, ['id' => $record->id, 'status' => 'published', 'published_at' => $publishedAt ?? '2025-04-01 12:11:59']);
        $this->get($list.'?q=Pengarsipan')->assertOk()->assertSee($record->title);
        $this->get($detail)->assertOk()->assertSee($record->title);
        foreach (['archived', 'republished'] as $actionName) {
            $this->assertDatabaseHas('admin_activity_logs', ['action' => $actionName, 'subject_type' => $record::class, 'subject_id' => $record->id]);
        }
    }
}
