<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Chord ID: the chords found in a separated song, as [[start, end, "Am"], …] (seconds). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('separations', function (Blueprint $t) {
            $t->json('chords')->nullable()->after('song_key');
        });
    }

    public function down(): void
    {
        Schema::table('separations', function (Blueprint $t) {
            $t->dropColumn('chords');
        });
    }
};
