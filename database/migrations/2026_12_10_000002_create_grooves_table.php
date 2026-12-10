<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The groove library, managed by admins and downloaded by the apps. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grooves', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('genre', 60)->index();
            $table->string('difficulty', 20)->default('beginner')->index(); // beginner | intermediate | advanced
            $table->unsignedSmallInteger('bpm');
            $table->unsignedSmallInteger('bpm_min');
            $table->unsignedSmallInteger('bpm_max');
            $table->text('notes')->nullable();
            $table->json('pattern');
            $table->boolean('is_published')->default(true)->index();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grooves');
    }
};
