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
            $t->string('otp_code', 6)->nullable();
            $t->timestamp('otp_expires_at')->nullable();
            $t->unsignedTinyInteger('otp_attempts')->default(0);
            $t->timestamp('otp_sent_at')->nullable();
            $t->string('role')->default('reader')->change();
        });
        DB::table('users')->where('role', 'borrower')->update(['role' => 'reader']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'reader')->update(['role' => 'borrower']);
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['otp_code', 'otp_expires_at', 'otp_attempts', 'otp_sent_at']);
            $t->string('role')->default('borrower')->change();
        });
    }
};
