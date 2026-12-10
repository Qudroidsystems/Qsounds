<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Songs sent from the apps to be split into stems (Demucs), and the stems made. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('separations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 191);
            $table->string('source_path');                  // storage/app/private/separations/{id}/source.ext
            $table->unsignedTinyInteger('stem_count')->default(4); // 2 | 4 | 6
            $table->string('status', 20)->default('queued')->index(); // queued | running | done | failed
            $table->uuid('job_id')->nullable();             // job_progress.job_id
            $table->decimal('bpm', 6, 2)->nullable();
            $table->string('song_key', 20)->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->json('stems')->nullable();              // [{name, path, format, peaks}]
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('separations');
    }
};
