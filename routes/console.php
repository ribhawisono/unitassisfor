<?php

use App\Models\Aspirasi;
use App\Models\User;
use App\Services\TrafficReport;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Artisan::command('unitas:grant-admin {email}', function () {
    $email = $this->argument('email');
    $password = $this->secret('Kata sandi admin baru (minimal 12 karakter)');
    $confirmation = $this->secret('Konfirmasi kata sandi');
    $validator = Validator::make(
        ['email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        ['email' => 'required|email|max:255', 'password' => 'required|string|min:12|max:72|confirmed'],
    );

    if ($validator->fails() || strlen($password ?? '') > 72) {
        $this->error('Gunakan email valid, kata sandi 12–72 byte, dan konfirmasi yang sama.');

        return 1;
    }

    $user = User::firstOrNew(['email' => $email]);
    $user->forceFill([
        'name' => $user->name ?? 'Administrator Unitas SI',
        'password' => Hash::make($password),
        'remember_token' => null,
        'is_admin' => true,
    ])->saveOrFail();

    $this->info('Akses admin berhasil diberikan.');

    return 0;
})->purpose('Create or grant administrator access and set a new password');


Artisan::command('unitas:debug-aspirasi', function () {
    $aspirasi = new Aspirasi;
    $connection = $aspirasi->getConnection();
    $query = $aspirasi->newQuery()->useWritePdo();

    $this->line('DB_CONNECTION aktif: '.$connection->getName().' ('.$connection->getDriverName().')');
    $this->line('Database aktif: '.$connection->getDatabaseName());
    $this->line('Total aspirasis: '.$query->count());

    // The current schema stores name and anonymous, so derive the diagnostic labels.
    $rows = $query->latest('id')->limit(5)->get(['id', 'name', 'npm', 'anonymous', 'created_at'])
        ->map(fn (Aspirasi $entry) => [
            $entry->id,
            $entry->anonymous ? null : $entry->name,
            $entry->anonymous ? null : $entry->npm,
            $entry->anonymous ? 'Anonim' : 'Beridentitas',
            $entry->created_at?->toDateTimeString(),
        ])->all();

    $this->table(['id', 'nama', 'npm', 'kategori', 'created_at'], $rows);
})->purpose('Inspect the active Aspirasi database and the five latest submissions');

Artisan::command('academic:import-legacy', function () {
    $counts = app(\App\Services\LegacyAcademicImporter::class)->import();
    app(\App\Services\ContentMigration::class)->run('kurikulum');
    foreach ($counts as $key => $count) $this->line($key.': '.$count);
    $this->info('Import selesai; perubahan admin tidak ditimpa pada proses berikutnya.');
})->purpose('Import jadwal dan FAQ dari berkas JSON lama secara idempoten');

foreach (['academic:import-kurikulum'=>['kurikulum'], 'campus:import-legacy'=>['campus'], 'legacy:import-content'=>['blog','events']] as $command=>$scopes) {
    Artisan::command($command, function() use($scopes) {
        foreach($scopes as $scope) foreach(app(\App\Services\ContentMigration::class)->run($scope) as $table=>$count) $this->line($table.': '.$count);
    });
}

Schedule::command('media:prune --dry-run')->daily()->withoutOverlapping();

Artisan::command('analytics:prune', function (TrafficReport $traffic) {
    $deleted = $traffic->pruneBefore(today()->subDays(400));
    $this->info("Data kunjungan lama yang dihapus: {$deleted}.");
})->purpose('Hapus data kunjungan mentah yang berusia lebih dari 400 hari');

Schedule::command('analytics:prune')->dailyAt('02:30')->withoutOverlapping();
