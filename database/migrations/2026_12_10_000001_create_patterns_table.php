<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Users' own drum patterns, synced from the apps. The id is the UUID made on the device,
 * so the same pattern has the same id everywhere. Deletions are kept (deleted_at) so other
 * devices hear about them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patterns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->json('data');
            $table->timestamp('client_updated_at', 3);  // when the user last edited it (device clock)
            $table->timestamp('deleted_at', 3)->nullable();
            $table->timestamps(3);                      // updated_at: when the server last changed it

            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patterns');
    }
};
