<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AcademicResolver{
 public function scopeImported(string $scope):bool{return Schema::hasTable('academic_import_scopes')&&DB::table('academic_import_scopes')->where('scope',$scope)->exists();}
 public function activeTerm(): ?object {
  return DB::table('academic_terms')->whereNotNull('published_at')->where('published_at', '<=', now())->orderByDesc('published_at')->orderByDesc('id')->first();
 }
 public function schedules():array{
  if(!$this->scopeImported('schedules'))return SiteSettings::legacy('jadwal')+['kelas'=>[]];
  $term=$this->activeTerm();if(!$term)return ['kelas'=>[]];
  $classes=DB::table('academic_classes')->where('term_id',$term->id)->orderBy('semester')->orderBy('code')->get();$rows=DB::table('academic_schedules')->whereIn('class_id',$classes->pluck('id'))->orderBy('sort_order')->orderBy('id')->get();$dates=DB::table('academic_schedule_dates')->whereIn('schedule_id',$rows->pluck('id'))->orderBy('meeting_date')->get()->groupBy('schedule_id');$by=$rows->groupBy('class_id');
  return ['tahun_ajaran'=>$term->academic_year,'semester_berjalan'=>ucfirst($term->term),'kelas'=>$classes->map(function($c)use($by,$dates){$out=['semester'=>$c->semester,'kelas'=>$c->code,'kuliah'=>[],'praktikum'=>[]];foreach($by->get($c->id,collect()) as $s){$meet=['sebelum_uts'=>[],'sesudah_uts'=>[]];foreach($dates->get($s->id,collect()) as $d)$meet[$d->phase][]=$d->meeting_date;$out[$s->type][]=['hari'=>$s->weekday,'mulai'=>substr($s->starts_at,0,5),'selesai'=>substr($s->ends_at,0,5),'mata_kuliah'=>$s->course_name,'kode'=>$s->course_code,'dosen'=>$s->lecturer,'ruang'=>$s->room,'sks'=>$s->sks,'tanda'=>$s->note??'','pertemuan'=>$meet];}return $out;})->all()];
 }
 public function faqs(string $placement):array{if(!$this->scopeImported('faqs') && !DB::table('faqs')->where('placement',$placement)->exists())return $placement==='home'?(SiteSettings::legacy('unitas')['faq']??[]):[];return DB::table('faqs')->where('placement',$placement)->where('is_published',true)->orderBy('sort_order')->orderBy('id')->get(['question','answer'])->map(fn($x)=>(array)$x)->all();}
 public function timelines():array{if(!Schema::hasTable('academic_timelines'))return [];return DB::table('academic_timelines')->join('academic_terms','academic_terms.id','=','academic_timelines.term_id')->whereNotNull('academic_terms.published_at')->where('academic_terms.published_at','<=',now())->where('is_published',true)->orderBy('sort_order')->orderBy('starts_on')->get(['academic_timelines.*'])->all();}
 public function groups():array{if(!Schema::hasTable('academic_group_links'))return [];return DB::table('academic_group_links')->where('is_published',true)->orderBy('title')->get()->all();}
}
