<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('email')->nullable()->change();
            $t->string('phone', 16)->nullable()->unique();
            $t->string('role')->default('borrower');
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('books', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained();
            $t->string('title');
            $t->string('author');
            $t->unsignedInteger('quantity');
            $t->decimal('price', 12, 2);
            $t->text('description');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('Provide email addresses for phone-only accounts before rollback.');
        }
        Schema::dropIfExists('books');
        Schema::dropIfExists('categories');
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['phone']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['phone', 'role']);
            $t->string('email')->nullable(false)->change();
        });
    }
};
