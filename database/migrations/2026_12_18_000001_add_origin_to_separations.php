<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Where a song was split: on this server, or on the player's computer and uploaded (cloud copy). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('separations', function (Blueprint $table) {
            $table->string('origin', 10)->default('server')->after('stem_count'); // server | device
        });
    }

    public function down(): void
    {
        Schema::table('separations', function (Blueprint $table) {
            $table->dropColumn('origin');
        });
    }
};
