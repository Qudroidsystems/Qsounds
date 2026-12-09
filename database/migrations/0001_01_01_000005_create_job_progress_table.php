<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Progress of long background jobs (stem separation, beat detection, exports). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_progress', function (Blueprint $table) {
            $table->id();
            $table->uuid('job_id')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40)->index();              // separation, beats, export…
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedTinyInteger('progress')->default(0); // 0–100
            $table->string('message')->nullable();            // "Separating stems…"
            $table->json('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_progress');
    }
};
