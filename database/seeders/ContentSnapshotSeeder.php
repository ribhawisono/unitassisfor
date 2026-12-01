<?php

namespace Database\Seeders;

use App\Services\ContentSnapshot;
use Illuminate\Database\Seeder;

class ContentSnapshotSeeder extends Seeder
{
    public function run(): void
    {
        app(ContentSnapshot::class)->restore();
    }
}
