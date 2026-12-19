<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $t) {
            $t->string('key', 50)->nullable();
            $t->string('ar')->nullable();
            $t->string('en')->nullable();
        });
        foreach (DB::table('categories')->get() as $category) {
            DB::table('categories')->where('id', $category->id)
                ->update(['key' => 'cat-'.$category->id, 'ar' => $category->name, 'en' => $category->name]);
        }
        Schema::table('categories', function (Blueprint $t) {
            $t->dropUnique(['name']);
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->dropColumn('name');
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->string('key', 50)->nullable(false)->change();
            $t->string('ar')->nullable(false)->change();
            $t->string('en')->nullable(false)->change();
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->unique('key');
        });

        Schema::table('books', function (Blueprint $t) {
            $t->renameColumn('quantity', 'stock');
            $t->renameColumn('description', 'desc_ar');
        });
        Schema::table('books', function (Blueprint $t) {
            $t->unsignedInteger('price')->change();
            $t->string('title_ar')->nullable();
            $t->string('author_ar')->nullable();
            $t->string('cover')->nullable();
            $t->text('desc_en')->nullable();
            $t->decimal('rating', 2, 1)->default(0);
            $t->unsignedInteger('pages')->default(0);
            $t->unsignedSmallInteger('year')->default(0);
            $t->string('publisher_en')->nullable();
            $t->string('publisher_ar')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $t) {
            $t->dropColumn(['title_ar', 'author_ar', 'cover', 'desc_en', 'rating', 'pages', 'year', 'publisher_en', 'publisher_ar']);
        });
        Schema::table('books', function (Blueprint $t) {
            $t->decimal('price', 12, 2)->change();
            $t->renameColumn('stock', 'quantity');
            $t->renameColumn('desc_ar', 'description');
        });

        Schema::table('categories', function (Blueprint $t) {
            $t->string('name')->nullable();
        });
        DB::table('categories')->update(['name' => DB::raw('en')]);
        Schema::table('categories', function (Blueprint $t) {
            $t->dropUnique(['key']);
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->dropColumn(['key', 'ar', 'en']);
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->string('name')->nullable(false)->change();
        });
        Schema::table('categories', function (Blueprint $t) {
            $t->unique('name');
        });
    }
};
