<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('library_notifications');
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('type');
            $t->json('data');
            $t->string('event_key')->nullable()->unique();
            $t->timestamp('read_at')->nullable();
            // The explicit default stops MariaDB (XAMPP) from adding ON UPDATE CURRENT_TIMESTAMP.
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::create('library_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('event_key');
            $t->json('data');
            $t->timestamp('created_at');
            $t->unique(['user_id', 'event_key']);
        });
    }
};
