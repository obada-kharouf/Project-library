<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_permissions(): void
    {
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $headers = ['Authorization' => 'Bearer '.$owner->createToken('test')->plainTextToken];
        $category = Category::create(['name' => 'Science']);
        $data = ['category_id' => $category->id, 'title' => 'Optics', 'author' => 'Author', 'price' => '9.50', 'quantity' => 2, 'description' => 'Light'];
        $id = $this->postJson('/api/books', $data, $headers)->assertCreated()->json('id');
        $this->postJson('/api/books', ['quantity' => 0] + $data, $headers)->assertCreated();
        $other = Category::create(['name' => 'History']);
        $this->postJson('/api/books', ['category_id' => $other->id] + $data, $headers)->assertCreated();
        $this->getJson('/api/books?category_id='.$category->id)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/books?search=Author')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/books?search=Optics')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/categories?search=Sci')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/books/'.$id)->assertOk()->assertJson($data);
    }
}
