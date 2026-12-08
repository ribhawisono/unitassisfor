<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AcademicResolver{
 public function scopeImported(string $scope):bool{return Schema::hasTable('academic_import_scopes')&&DB::table('academic_import_scopes')->where('scope',$scope)->exists();}
 public function activeTerm(): ?object {
  return AcademicPeriods::published(includeShort: true);
 }
 public function schedules(?object $term = null):array{
  $term ??= AcademicPeriods::published();
  if(!$term)return $this->scopeImported('schedules') ? ['kelas'=>[]] : SiteSettings::legacy('jadwal')+['kelas'=>[]];
  $classes=DB::table('academic_classes')->where('term_id',$term->id)->orderBy('semester')->orderBy('code')->get();$rows=DB::table('academic_schedules')->whereIn('class_id',$classes->pluck('id'))->orderBy('sort_order')->orderBy('id')->get();$dates=DB::table('academic_schedule_dates')->whereIn('schedule_id',$rows->pluck('id'))->orderBy('meeting_date')->get()->groupBy('schedule_id');$by=$rows->groupBy('class_id');
  return ['tahun_ajaran'=>$term->academic_year,'semester_berjalan'=>ucfirst($term->term),'kelas'=>$classes->map(function($c)use($by,$dates){$out=['semester'=>$c->semester,'kelas'=>$c->code,'kuliah'=>[],'praktikum'=>[]];foreach($by->get($c->id,collect()) as $s){$meet=['sebelum_uts'=>[],'sesudah_uts'=>[]];foreach($dates->get($s->id,collect()) as $d)$meet[$d->phase][]=$d->meeting_date;$out[$s->type][]=['hari'=>$s->weekday,'mulai'=>substr($s->starts_at,0,5),'selesai'=>substr($s->ends_at,0,5),'mata_kuliah'=>$s->course_name,'kode'=>$s->course_code,'dosen'=>$s->lecturer,'ruang'=>$s->room,'sks'=>$s->sks,'tanda'=>$s->note??'','pertemuan'=>$meet];}return $out;})->all()];
 }
 public function faqs(string $placement):array{if(!$this->scopeImported('faqs') && !DB::table('faqs')->where('placement',$placement)->exists())return $placement==='home'?(SiteSettings::legacy('unitas')['faq']??[]):[];return DB::table('faqs')->where('placement',$placement)->where('is_published',true)->orderBy('sort_order')->orderBy('id')->get(['question','answer'])->map(fn($x)=>(array)$x)->all();}
 public function timelines(): array
 {
     if (!Schema::hasTable('academic_timelines')) {
         return [];
     }

     return DB::table('academic_timelines as agenda')
         ->join('academic_terms as periode', 'periode.id', '=', 'agenda.term_id')
         ->where('agenda.is_published', true)
         ->where(fn ($query) => $query->where('periode.published_at', '<=', now())
             ->orWhere('agenda.type', 'kalender'))
         ->orderByDesc('periode.academic_year')->orderBy('agenda.sort_order')
         ->orderBy('agenda.starts_on')->orderBy('agenda.id')
         ->get(['agenda.*', 'periode.term', 'periode.academic_year', 'periode.catatan_kaki'])
         ->each(function ($agenda) {
             $agenda->date_label = self::calendarDateLabel($agenda);
         })->all();
 }

 private static function calendarDateLabel(object $agenda): string
 {
     $start = \Illuminate\Support\Carbon::parse($agenda->starts_on)->locale('id');
     $end = \Illuminate\Support\Carbon::parse($agenda->ends_on)->locale('id');
     $format = $agenda->month_only ? 'F Y' : 'j F Y';
     $last = $end->translatedFormat($format);
     if ($start->translatedFormat($format) === $last) {
         return $last;
     }

     $firstFormat = $start->year === $end->year ? ($agenda->month_only ? 'F' : 'j F') : $format;
     return $start->translatedFormat($firstFormat).' – '.$last;
 }
}
