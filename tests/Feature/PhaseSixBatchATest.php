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
 public function test_archive_recovery_is_repeatable_and_uses_matching_divisions():void {
  $this->seed(\Database\Seeders\StructureImportSeeder::class);
  $period=Period::where('slug','2024-2025')->firstOrFail();
  $this->assertSame(8,$period->members()->count());
  $this->seed(\Database\Seeders\StructureImportSeeder::class);
  $this->assertSame(8,$period->members()->count());
  $this->get('/about/struktural?periode=2024-2025')->assertOk()->assertSee('M. Roihan Hidayatullah')->assertSee('Jane Janitra M.A')->assertSee('koordinator-24');
 }
 public function test_banner_upload_clone_and_reset_are_period_scoped():void {
  \Illuminate\Support\Facades\Storage::fake('public');
  $this->actingAs(User::factory()->create(['is_admin'=>true]));
  $old=Period::create(['name'=>'Old','label'=>'Old','slug'=>'old','is_active'=>true]);
  $division=Division::create(['name'=>'PSDM','slug'=>'psdm']); $old->divisions()->attach($division);
  $image=\Illuminate\Http\UploadedFile::fake()->createWithContent('group.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a7xkAAAAASUVORK5CYII='));
  $this->post(route('admin.periods.banner',[$old,$division]),['banner_image'=>$image])->assertSessionHasNoErrors();
  $path=$old->divisions()->first()->pivot->banner_image;
  \Illuminate\Support\Facades\Storage::disk('public')->assertExists($path);
  $this->post('/admin/periods',['name'=>'New','is_published'=>1,'clone_from'=>$old->id])->assertSessionHasNoErrors();
  $new=Period::latest('id')->first();
  $this->assertNull($new->divisions()->first()->pivot->banner_image);
  $this->assertSame($path,$old->divisions()->first()->pivot->banner_image);
  $this->post(route('admin.periods.banner',[$old,$division]),['reset'=>1])->assertSessionHasNoErrors();
  $this->assertNull($old->divisions()->first()->pivot->banner_image);
  \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($path);
 }
}
