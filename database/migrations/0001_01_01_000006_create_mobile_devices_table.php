<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Devices signed in to the app (phones, tablets, desktops).
 * Holds the push (FCM) token of each device for notifications.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mobile_devices')) return;

        Schema::create('mobile_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->unsignedBigInteger('token_id')->nullable()->index(); // personal_access_tokens.id
            $table->string('push_token', 512)->nullable();
            $table->string('platform', 20)->nullable();      // android | ios | macos | windows | linux
            $table->string('device_name', 120)->nullable();
            $table->string('app_version', 30)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique('push_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_devices');
    }
};
