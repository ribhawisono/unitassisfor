<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
class NavigationPolishTest extends TestCase {
 use RefreshDatabase;
 public function test_sidebar_keeps_shared_groups_and_simplifies_academic_destinations():void {
  $this->actingAs(User::factory()->create(['is_admin'=>true]));
  $response=$this->get('/admin')->assertOk();
  foreach(['Utama','Akademik & Perkuliahan','Publikasi & Kampus','Organisasi'] as $heading)$response->assertSee($heading);
  foreach(['dashboard','settings','submissions','aspirasi','articles','events','informasi','modul','periods','members'] as $name)$response->assertSee(route('admin.'.$name));
  $response->assertSee(route('admin.academic.schedules'));
  foreach(['timelines','faqs'] as $kind)$response->assertSee(route('admin.academic.index',$kind));
  foreach(['terms','classes','groups'] as $kind)$response->assertDontSee(url('/admin/academic/'.$kind));
  foreach(['courses','campuses','attributes'] as $kind)$response->assertSee(route('admin.content.index',$kind));
  $response->assertSee('action="'.route('logout').'"',false);
  $active=$this->get('/admin/content/facilities')->assertOk()->getContent();
  $this->assertMatchesRegularExpression('/expanded: true[^>]+aria-label="Publikasi &amp; Kampus"/',$active);
 }
 public function test_public_navigation_preserves_configured_top_level_and_dropdown_links():void {
  $response=$this->get('/')->assertOk();
  $items=app(\App\Services\SiteSettings::class)->unitas()['navigation'];
  foreach($items as $item){$response->assertSee($item['name'])->assertSee(url($item['url']));foreach($item['dropdown']??[] as $child)$response->assertSee($child['name'])->assertSee(url($child['url']));}
  $response->assertSee('activeDropdown: null',false)->assertSee('pt-2',false)->assertSee('150);',false)->assertSee('aria-expanded',false);
 }
}
