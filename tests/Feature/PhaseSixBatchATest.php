<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\{User,Period,Division};
class PhaseSixBatchATest extends TestCase {
 use RefreshDatabase;
 public function test_creation_cloning_and_activation_preserve_archive():void {
  $this->actingAs(User::factory()->create(['is_admin'=>true]));
  $old=Period::create(['name'=>'2025/2026','label'=>'2025/2026','slug'=>'2025-2026','status'=>'active','is_active'=>true]);
  $division=Division::create(['name'=>'PSDM','slug'=>'psdm']); $old->divisions()->attach($division);
  $this->post('/admin/periods',['name'=>'2026/2027','cabinet_name'=>'Baru','is_published'=>1,'clone_from'=>$old->id])->assertSessionHasNoErrors();
  $new=Period::latest('id')->first(); $this->assertTrue($new->divisions->contains($division));
  $this->post('/admin/periods/'.$new->id.'/activate')->assertRedirect();
  $this->assertSame('demisioner',$old->fresh()->status); $this->assertTrue((bool)$new->fresh()->is_active);
  $this->assertTrue($old->fresh()->divisions->contains($division));
  $this->get('/about/struktural')->assertOk()->assertSee('Baru');
  $this->get('/about/struktural?periode='.$old->slug)->assertOk()->assertSee('Arsip Demisioner');
  $this->get('/admin/periods')->assertOk()->assertSee('overflow-x-auto')->assertSee('min-w-[720px]',false);
 }
}
