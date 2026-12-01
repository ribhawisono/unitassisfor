<?php

namespace App\Console\Commands;

use App\Services\ContentSnapshot;
use Illuminate\Console\Command;
use RuntimeException;

class SnapshotContent extends Command
{
    protected $signature = 'content:snapshot {--only=all : all|articles|events|information} {--path= : Jalur JSON keluaran}';

    protected $description = 'Ekspor konten publik, arsip jadwal akademik, dan media terkait';

    public function handle(ContentSnapshot $snapshot): int
    {
        $path = $this->option('path') ?? ContentSnapshot::path();

        try {
            $counts = $snapshot->export($path, $this->option('only'));
        } catch (RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $this->info("Snapshot konten disimpan ke {$path} ({$counts['records']} data, {$counts['media']} berkas media).");

        return self::SUCCESS;
    }
}
