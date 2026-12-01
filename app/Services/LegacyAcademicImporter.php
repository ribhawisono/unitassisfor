<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class LegacyAcademicImporter{
 public function import():array{return DB::transaction(function(){
  $this->importSchedules();
  if(!DB::table('academic_import_scopes')->where('scope','faqs')->exists()){foreach(SiteSettings::legacy('unitas')['faq']??[] as $i=>$faq)DB::table('faqs')->insert(['placement'=>'home','question'=>$faq['question'],'answer'=>$faq['answer'],'sort_order'=>$i,'is_published'=>true,'legacy_key'=>'home:'.$i,'created_at'=>now(),'updated_at'=>now()]);DB::table('academic_import_scopes')->insert(['scope'=>'faqs','imported_at'=>now()]);}
  return ['terms'=>DB::table('academic_terms')->count(),'classes'=>DB::table('academic_classes')->count(),'schedules'=>DB::table('academic_schedules')->count(),'meeting_dates'=>DB::table('academic_schedule_dates')->count(),'timelines'=>DB::table('academic_timelines')->count(),'group_links'=>DB::table('academic_group_links')->count(),'faqs'=>DB::table('faqs')->count()];},3);}

 public function importSchedules(): void
 {
     if (! DB::table('academic_import_scopes')->insertOrIgnore(['scope' => 'schedules', 'imported_at' => now()])) {
         return;
     }

     $data = SiteSettings::legacy('jadwal');
     $parity = strtolower($data['semester_berjalan']);
     $termId = DB::table('academic_terms')->insertGetId([
         'academic_year' => $data['tahun_ajaran'],
         'term' => in_array($parity, ['ganjil', 'genap'], true) ? $parity : 'pendek',
         'published_at' => now(),
         'created_at' => now(),
         'updated_at' => now(),
     ]);

     foreach ($data['kelas'] as $class) {
         $classId = DB::table('academic_classes')->insertGetId([
             'term_id' => $termId,
             'semester' => $class['semester'],
             'code' => $class['kelas'],
             'created_at' => now(),
             'updated_at' => now(),
         ]);

         foreach (['kuliah', 'praktikum'] as $type) {
             foreach ($class[$type] ?? [] as $order => $row) {
                 $id = DB::table('academic_schedules')->insertGetId([
                     'class_id' => $classId,
                     'type' => $type,
                     'course_name' => $row['mata_kuliah'],
                     'lecturer' => $row['dosen'] ?? '',
                     'room' => $row['ruang'] ?? '',
                     'sks' => $row['sks'] ?? null,
                     'weekday' => $row['hari'],
                     'starts_at' => $row['mulai'],
                     'ends_at' => $row['selesai'],
                     'note' => $row['tanda'] ?? null,
                     'sort_order' => $order,
                     'created_at' => now(),
                     'updated_at' => now(),
                 ]);

                 foreach ($row['pertemuan'] ?? [] as $phase => $dates) {
                     foreach (array_unique($dates) as $date) {
                         DB::table('academic_schedule_dates')->insert([
                             'schedule_id' => $id,
                             'meeting_date' => $date,
                             'phase' => $phase,
                         ]);
                     }
                 }
             }
         }
     }
 }
}
