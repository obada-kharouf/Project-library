<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('status')->default('preparing');
            $t->string('payment_status')->default('unpaid');
            $t->string('location');
            $t->string('payment_method');
            $t->string('payment_reference')->nullable();
            $t->decimal('total', 18, 2);
            $t->timestamp('shipped_at')->nullable()->index();
            $t->timestamp('received_at')->nullable();
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('book_id')->constrained();
            $t->unsignedInteger('quantity');
            $t->decimal('price', 12, 2);
            $t->date('due_date')->index();
            $t->timestamp('returned_at')->nullable();
            $t->unique(['order_id', 'book_id']);
        });
        Schema::create('favorites', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained();
            $t->foreignId('book_id')->constrained();
            $t->primary(['user_id', 'book_id']);
        });
        Schema::create('library_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('event_key');
            $t->json('data');
            $t->timestamp('created_at');
            $t->unique(['user_id', 'event_key']);
        });
    }

    public function down(): void
    {
        foreach (['library_notifications', 'favorites', 'order_items', 'orders'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
