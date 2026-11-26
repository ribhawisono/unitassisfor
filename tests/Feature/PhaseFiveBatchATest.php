<?php
namespace Tests\Feature;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class PhaseFiveBatchATest extends TestCase
{
 use RefreshDatabase;
 private function admin(){return User::factory()->create(['is_admin'=>true]);}
 public function test_settings_resolve_database_then_legacy_then_safe_default_and_keep_false_empty():void
 {
  $service=app(SiteSettings::class);$legacy=SiteSettings::legacy('unitas');
  $this->assertSame($legacy['hero'],$service->get('hero'));
  $this->assertSame('Unitas Sistem Informasi',$service->get('brand')['name']);
  SiteSetting::create(['key'=>'feature_voting','value'=>['coming_soon'=>false]]);
  SiteSetting::create(['key'=>'quick_access','value'=>[]]);
  $this->assertFalse($service->get('feature_voting')['coming_soon']);$this->assertSame([],$service->get('quick_access'));
 }
 public function test_settings_off_validation_and_version_conflict():void
 {
  $this->actingAs($this->admin());$value=app(SiteSettings::class)->get('feature_voting');$value['coming_soon']=false;
  foreach(['','http://foo.test','javascript:alert(1)','/admin'] as $url){$value['destination']=$url;$this->put('/admin/settings',['key'=>'feature_voting','version'=>0,'value'=>$value])->assertSessionHasErrors();}
  $value['destination']='https://example.org/vote';$this->put('/admin/settings',['key'=>'feature_voting','version'=>0,'value'=>$value])->assertSessionHasNoErrors();
  $this->put('/admin/settings',['key'=>'feature_voting','version'=>0,'value'=>$value])->assertSessionHasErrors('version');
  $this->get('/voting')->assertOk()->assertSee('https://example.org/vote');$this->get('/recruitment')->assertRedirect('/oprec');$this->get('/store')->assertRedirect('/shop');
 }
 public function test_structured_navigation_slides_footer_links_and_settings_layout():void
 {
  $this->actingAs($this->admin());$this->get('/admin/settings')->assertOk()->assertSee('Navigasi')->assertSee('Slides')->assertSee('Tautan Footer')->assertSee('overflow-x-auto',false);
  $values=app(SiteSettings::class)->defaults();
  foreach(['navigation','hero','footer','profile_unitas'] as $key){$this->put('/admin/settings',['key'=>$key,'version'=>0,'value'=>$values[$key]])->assertSessionHasNoErrors();}
 }
}
