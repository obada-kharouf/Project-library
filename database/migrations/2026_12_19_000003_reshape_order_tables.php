<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->renameColumn('location', 'address');
            $t->dropColumn('payment_reference');
            $t->string('payment_proof')->nullable();
        });
        DB::table('orders')->whereNotIn('payment_method', ['cash', 'transfer'])->update(['payment_method' => 'cash']);
        DB::table('orders')->update(['total' => DB::raw('ROUND(total)')]);
        Schema::table('orders', fn (Blueprint $t) => $t->unsignedInteger('total')->change());

        // returned_at and unique(order_id, book_id) already exist.
        Schema::table('order_items', function (Blueprint $t) {
            $t->renameColumn('due_date', 'return_date');
            $t->dropColumn('quantity');
            $t->string('title')->nullable();
            $t->string('title_ar')->nullable();
            $t->string('cover')->nullable();
        });
        $fromBook = fn (string $column) => DB::raw("(select $column from books where books.id = order_items.book_id)");
        DB::table('order_items')->update([
            'title' => $fromBook('title'),
            'title_ar' => $fromBook('title_ar'),
            'cover' => $fromBook('cover'),
            'price' => DB::raw('ROUND(price)'),
        ]);
        Schema::table('order_items', function (Blueprint $t) {
            $t->string('title')->nullable(false)->change();
            $t->unsignedInteger('price')->change();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $t) {
            $t->renameColumn('return_date', 'due_date');
            $t->dropColumn(['title', 'title_ar', 'cover']);
            $t->unsignedInteger('quantity')->default(1);
            $t->decimal('price', 12, 2)->change();
        });
        Schema::table('orders', function (Blueprint $t) {
            $t->renameColumn('address', 'location');
            $t->dropColumn('payment_proof');
            $t->string('payment_reference')->nullable();
            $t->decimal('total', 18, 2)->change();
        });
    }
};
