<?php
namespace App\Http\Controllers;
use App\Support\ManagementPhoto;
use App\Support\ArticleMedia;
use App\Support\PublicMediaPath;
use App\Models\Member;
use App\Models\Period;
use App\Models\Division;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class PeriodController extends Controller
{
 public function index()
 {
  return view('admin.periods.index', [
   'periods' => Period::with('divisions')->withCount(['members','divisions'])->orderByDesc('id')->get(),
   'mandateDivisions' => Division::whereIn('slug', Division::MANDATE_SLUGS)->orderBy('name')->get(),
  ]);
 }
 public function save(Request $request, ?Period $period=null) {
  $data=$request->validate(['name'=>'required|string|max:100','cabinet_name'=>'nullable|string|max:100','description'=>'nullable|string|max:5000','is_published'=>'required|boolean','clone_from'=>'nullable|exists:periods,id']);
  DB::transaction(function() use($data,$period,$request) {
   $source=$data['clone_from']??null; unset($data['clone_from']);
   $data['label']=$data['name'];
   if(!$period) { $data['slug']=Str::slug($data['name']).'-'.Str::lower(Str::random(8)); $period=Period::create($data+['status'=>'demisioner','is_active'=>false]); }
   else {
    $period = Period::query()->lockForUpdate()->findOrFail($period->id);
    $this->authorizeArchive($request, $period);
    $period->update($data);
   }
   // Copy assignments only: historical members and divisions retain their original ownership.
   if($source && (int)$source!==$period->id) $period->divisions()->syncWithoutDetaching(Period::findOrFail($source)->divisions()->pluck('divisions.id'));
  }, 5);
  return redirect()->route('admin.periods')->with('success','Periode tersimpan.');
 }
 public function activate(Period $period) {
  DB::transaction(function() use($period) {
   // Lock the complete period set in a consistent order before switching the active pointer.
   $periods = Period::query()->orderBy('id')->lockForUpdate()->get();
   abort_unless($periods->contains('id', $period->id), 404);
   foreach ($periods as $item) {
    $item->update($item->is($period) ? ['status'=>'active','is_active'=>true,'is_published'=>true] : ['status'=>'demisioner','is_active'=>false]);
   }
  },5);
  return back()->with('success','Periode aktif diperbarui.');
 }
 public function destroy(Request $request, Period $period)
 {
  DB::transaction(function () use ($period, $request) {
   $current = Period::query()->lockForUpdate()->findOrFail($period->id);
   if ($current->is_active) {
    throw ValidationException::withMessages(['period' => 'Jadikan periode lain aktif sebelum menghapus periode ini.']);
   }
   if ($current->members()->exists() || $current->divisions()->exists()) {
    $this->authorizeArchive($request, $current);
   }
   $portraits = $current->members()->lockForUpdate()->get(['photo_primary', 'photo_secondary']);
   $paths = $portraits->pluck('photo_primary')->concat($portraits->pluck('photo_secondary'))
       ->concat(DB::table('division_period')->where('period_id', $current->id)->lockForUpdate()->pluck('banner_image'));
   $current->delete();
   DB::afterCommit(fn () => $this->removeUnusedPeriodMedia($paths->all()));
  }, 5);

  return back()->with('success', 'Periode kepengurusan dihapus.');
 }
 private function removeUnusedPeriodMedia(array $paths): void
 {
  $candidates = [];
  foreach (array_filter($paths) as $path) {
   $path = preg_replace('~^/?storage/~', '', $path);
   if (Str::startsWith($path, ['members/', 'division-banners/']) && PublicMediaPath::allowed($path)) {
    $candidates[$path] = true;
   }
  }
  if (!$candidates) return;

  // Legacy rows can refer to the same upload by a storage URL instead of a disk path.
  $retain = static function (?string $reference) use (&$candidates): void {
   $path = rawurldecode((string) parse_url($reference ?? '', PHP_URL_PATH));
   unset($candidates[preg_replace('~^.*?/storage/|^storage/~', '', $path)]);
  };
  foreach (Member::select('id', 'photo_primary', 'photo_secondary')->lazyById() as $member) {
   $retain($member->photo_primary);
   $retain($member->photo_secondary);
  }
  foreach (DB::table('division_period')->whereNotNull('banner_image')->distinct()->pluck('banner_image') as $banner) {
   $retain($banner);
  }
  foreach (array_keys($candidates) as $path) {
   ArticleMedia::remove('public', $path);
  }
 }
 private function authorizeArchive(Request $request, Period $period): void
 {
  abort_if(! $period->is_active && ! in_array($request->input('unlock_archive'), ['1', 1], true),
   403, 'Buka kunci arsip sebelum mengubah periode ini.');
 }

 public function banner(Request $request, Period $period, int $division) {
  $this->authorizeArchive($request, $period);
  abort_unless($period->divisions()->where('divisions.id',$division)->exists(),404);
  $request->validate([
   'reset' => ['nullable', 'boolean'],
   'banner_image' => [Rule::requiredIf(fn () => ! $request->boolean('reset')), 'nullable', ...ManagementPhoto::rules()],
  ]);
  $path = null;
  if (! $request->boolean('reset')) {
   $path = $request->file('banner_image')->store('division-banners', 'public');
   // A failed filesystem write must leave the existing pivot and photo intact.
   if (! $path) throw ValidationException::withMessages(['banner_image' => 'Foto gagal disimpan. Silakan coba lagi.']);
  }
  try {
   $old=DB::transaction(function() use($period,$division,$path,$request) {
    $current = Period::query()->lockForUpdate()->findOrFail($period->id);
    $this->authorizeArchive($request, $current);
    $row=DB::table('division_period')->where('period_id',$period->id)->where('division_id',$division)->lockForUpdate()->first();
    abort_unless($row,404);
    DB::table('division_period')->where('period_id',$period->id)->where('division_id',$division)->update(['banner_image'=>$path]);
    \App\Models\AdminActivityLog::record('updated', 'Periode', $current->name.' · Divisi #'.$division,
        Period::class, $current->id, ['banner_image' => ['old' => $row->banner_image, 'new' => $path]]);
    return $row->banner_image;
   }, 5);
  } catch (\Throwable $e) { if($path) \Illuminate\Support\Facades\Storage::disk('public')->delete($path); throw $e; }
  // Only remove files owned by this uploader, after metadata has committed.
  if($old && str_starts_with($old,'division-banners/') && !DB::table('division_period')->where('banner_image',$old)->exists()) \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
  return back()->with('success','Foto divisi diperbarui.');
 }
}
