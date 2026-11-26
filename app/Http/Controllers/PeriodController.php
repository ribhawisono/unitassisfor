<?php
namespace App\Http\Controllers;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class PeriodController extends Controller
{
 public function index() { return view('admin.periods.index',['periods'=>Period::withCount(['members','divisions'])->orderByDesc('id')->get()]); }
 public function save(Request $request, ?Period $period=null) {
  $data=$request->validate(['name'=>'required|string|max:100','cabinet_name'=>'nullable|string|max:100','description'=>'nullable|string|max:5000','is_published'=>'required|boolean','clone_from'=>'nullable|exists:periods,id']);
  DB::transaction(function() use($data,$period) {
   $source=$data['clone_from']??null; unset($data['clone_from']);
   $data['label']=$data['name'];
   if(!$period) { $data['slug']=Str::slug($data['name']).'-'.Str::lower(Str::random(8)); $period=Period::create($data+['status'=>'demisioner','is_active'=>false]); }
   else $period->update($data);
   // Copy assignments only: historical members and divisions retain their original ownership.
   if($source && (int)$source!==$period->id) $period->divisions()->syncWithoutDetaching(Period::findOrFail($source)->divisions()->pluck('divisions.id'));
  });
  return redirect()->route('admin.periods')->with('success','Periode tersimpan.');
 }
 public function activate(Period $period) {
  DB::transaction(function() use($period) {
   // Lock the complete period set in a consistent order before switching the active pointer.
   Period::orderBy('id')->lockForUpdate()->get();
   Period::query()->update(['status'=>'demisioner','is_active'=>false]);
   $period->update(['status'=>'active','is_active'=>true,'is_published'=>true]);
  },5);
  return back()->with('success','Periode aktif diperbarui.');
 }
}
