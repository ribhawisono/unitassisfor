<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_navigation_has_separate_desktop_and_accessible_drawer(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get('/admin')
            ->assertOk()->assertSee('aria-controls="admin-drawer"', false)
            ->assertSee('<dialog id="admin-drawer"', false)
            ->assertSee('aria-labelledby="admin-drawer-title"', false)
            ->assertSee('lg:block', false)->assertDontSee('x-show="open"', false);
    }

    public function test_anonymous_form_discards_identity_and_preserves_the_choice(): void
    {
        $this->get('/kontak/aspirasi')->assertSee('Nama dan NPM tidak disimpan untuk kiriman anonim');
        $this->post('/kontak/aspirasi', [
            'anonymous' => '1', 'name' => 'Rahasia', 'npm' => '202433501234', 'message' => 'Mohon perbarui informasi jadwal.',
        ])->assertRedirect('/kontak/aspirasi')->assertSessionHas('success');
        $this->assertDatabaseHas('aspirasis', ['anonymous' => true, 'name' => null, 'npm' => null]);
    }

    public function test_coming_soon_pages_link_to_existing_destinations(): void
    {
        foreach (['/voting', '/oprec', '/shop'] as $path) {
            $this->get($path)->assertOk()->assertSee(route('events.index'), false)
                ->assertSee('stroke-width="1.75"', false);
        }
        foreach (['events.index', 'about.unitas', 'contact.index'] as $name) {
            $this->get(route($name))->assertOk();
        }
    }
}
