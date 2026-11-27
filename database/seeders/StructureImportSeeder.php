<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\{Period,Division,Member};
class StructureImportSeeder extends Seeder {
 public function run():void {
 DB::transaction(function() {
 $period2024=self::period(['slug'=>'2024-2025','label'=>'2024/2025','is_active'=>false]);
        $divs2024 = [
            'koordinator' => self::division(['slug' => 'koordinator-24', 'name' => 'Koordinator & BPH']),
            'psdm'        => self::division(['slug' => 'psdm-24', 'name' => 'PSDM']),
            'komwira'     => self::division(['slug' => 'komwira-24', 'name' => 'Kewirausahaan']),
            'kominfo'     => self::division(['slug' => 'kominfo-24', 'name' => 'Kominfo']),
        ];

        $members2024 = [
            ["div" => "koordinator", "role" => "Koordinator", "name" => "M. Roihan Hidayatullah", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Memimpin jalannya organisasi periode 2024/2025."]],
            ["div" => "koordinator", "role" => "Sekretaris", "name" => "Jane Janitra M.A", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Mengelola administrasi dan kesekretariatan."]],
            ["div" => "koordinator", "role" => "Bendahara", "name" => "M. Asriel Amri", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Mengelola keuangan organisasi."]],
            ["div" => "psdm", "role" => "Kepala Divisi PSDM", "name" => "Manda Christoffel Kowas", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Memimpin divisi PSDM."]],
            ["div" => "psdm", "role" => "Anggota PSDM", "name" => "Narendro Ageng Winarsis", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Mengembangkan sumber daya manusia."]],
            ["div" => "komwira", "role" => "Kepala Divisi Kewirausahaan", "name" => "Deden Taufiqurrahman", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Mengelola dana usaha organisasi."]],
            ["div" => "kominfo", "role" => "Kepala Divisi Kominfo", "name" => "Fazri Aziz Siregar", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Mengelola media dan informasi."]],
            ["div" => "kominfo", "role" => "Anggota Kominfo", "name" => "Naufal Rafi Mudzafar", "p1" => "images/default-avatar.png", "p2" => null, "tupoksi" => ["Mendukung publikasi media organisasi."]],
        ];

        foreach ($members2024 as $m) {
            self::member([
                'period_id'       => $period2024->id,
                'division_id'     => $divs2024[$m['div']]->id,
                'role'            => $m['role'],
                'name'            => $m['name'],
                'photo_primary'   => $m['p1'],
                'photo_secondary' => $m['p2'],
                'tupoksi'         => $m['tupoksi'],
            ]);
        }


 DB::table('division_period')->insertOrIgnoreUsing(['division_id','period_id'], DB::table('members')->select(['division_id','period_id'])->distinct());
 });
 }
    private static function period(array $data) {
        return Period::firstOrCreate(['slug'=>$data['slug']], $data + ['name'=>$data['label'], 'status'=>$data['is_active']?'active':'demisioner', 'is_published'=>true]);
    }
    private static function division(array $data) { return Division::firstOrCreate(['slug'=>$data['slug']], $data); }
    private static function member(array $data) {
        $member = Member::firstOrCreate(['period_id'=>$data['period_id'], 'name'=>$data['name'], 'role'=>$data['role']], $data);
        // Repair historical division links without overwriting names, roles or uploaded portraits.
        if ($member->division_id !== $data['division_id']) $member->update(['division_id'=>$data['division_id']]);
        return $member;
    }
}
