<?php

namespace Database\Seeders;

use App\Models\Groove;
use Illuminate\Database\Seeder;

/**
 * The starter groove library: the same grooves that ship inside the app
 * (database/seeders/data/grooves.json ↔ lib/data/grooves.dart). Safe to run again.
 */
class GrooveSeeder extends Seeder
{
    public function run(): void
    {
        $list = json_decode((string) file_get_contents(__DIR__ . '/data/grooves.json'), true) ?: [];
        foreach ($list as $i => $g) {
            Groove::updateOrCreate(['slug' => $g['slug']], [
                'name'         => $g['name'],
                'genre'        => $g['genre'],
                'difficulty'   => $g['difficulty'],
                'bpm'          => $g['bpm'],
                'bpm_min'      => $g['bpm_min'],
                'bpm_max'      => $g['bpm_max'],
                'notes'        => $g['notes'],
                'pattern'      => $g['pattern'],
                'is_published' => true,
                'sort'         => $i,
            ]);
        }
        $this->command?->info(count($list) . ' grooves in the library.');
    }
}
