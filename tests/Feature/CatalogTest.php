<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_creates_catalog_and_public_search_finds_it(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Owner]));
        $this->postJson('/api/owner/categories', ['key' => 'science', 'ar' => 'علوم', 'en' => 'Science'])
            ->assertCreated()->assertJson(['key' => 'science', 'ar' => 'علوم', 'en' => 'Science']);
        $this->postJson('/api/owner/books', [
            'title' => 'Optics', 'author' => 'Noor', 'category' => 'science', 'price' => 9500, 'stock' => 0, 'desc_ar' => 'ضوء',
        ])->assertCreated()->assertJsonPath('category', 'science')->assertJsonPath('cover', null);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/books?search=Sci&category=science&sort=topRated')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Optics')->assertJsonPath('0.price', 9500)->assertJsonPath('0.stock', 0)
            ->assertJsonPath('0.category', 'science')->assertJsonPath('0.cover', null);
        $this->getJson('/api/books?category=missing')->assertOk()->assertExactJson([]);
        $this->getJson('/api/books/999')->assertNotFound();
    }

    public function test_empty_or_missing_optional_numbers_fall_back_to_zero(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Owner]));
        $this->postJson('/api/owner/categories', ['key' => 'science', 'ar' => 'علوم', 'en' => 'Science'])->assertCreated();

        $this->post('/api/owner/books', [
            'title' => 'Optics', 'author' => 'Noor', 'category' => 'science', 'price' => '0', 'stock' => '0', 'desc_ar' => 'ضوء',
            'pages' => '', 'rating' => '',
        ], ['Accept' => 'application/json'])->assertCreated()
            ->assertJsonPath('price', 0)->assertJsonPath('stock', 0)
            ->assertJsonPath('pages', 0)->assertJsonPath('year', 0)->assertJsonPath('rating', 0);
    }
}
