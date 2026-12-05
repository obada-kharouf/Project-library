<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_session_and_catalog_permissions(): void
    {
        $account = ['name' => 'Reader', 'phone' => '00 963 (999) 000001', 'password' => 'reader-demo', 'role' => 'owner'];
        $this->postJson('/api/v1/auth/register', $account)->assertCreated()->assertJsonPath('user.phone', '+963999000001')->assertJsonPath('user.role', 'borrower');
        $account['phone'] = '+963999000001';
        $this->postJson('/api/v1/auth/register', $account)->assertUnprocessable()->assertJsonValidationErrors('phone');
        $token = $this->postJson('/api/v1/auth/login', $account)->assertOk()->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->postJson('/api/v1/books', [], $headers)->assertForbidden();
        $this->postJson('/api/v1/auth/logout', [], $headers)->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me', $headers)->assertUnauthorized();

        $owner = User::factory()->create(['role' => 'owner']);
        $headers = ['Authorization' => 'Bearer '.$owner->createToken('test')->plainTextToken];
        $category = Category::create(['name' => 'Science']);
        $data = ['category_id' => $category->id, 'title' => 'Optics', 'author' => 'Author', 'price' => '9.50', 'quantity' => 2, 'description' => 'Light'];
        $id = $this->postJson('/api/v1/books', $data, $headers)->assertCreated()->json('id');
        $this->postJson('/api/v1/books', ['quantity' => 0] + $data, $headers)->assertCreated();
        $other = Category::create(['name' => 'History']);
        $this->postJson('/api/v1/books', ['category_id' => $other->id] + $data, $headers)->assertCreated();
        $this->getJson('/api/v1/books?category_id='.$category->id)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/v1/books?search=Author')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/books?search=Optics')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/categories?search=Sci')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/books/'.$id)->assertOk()->assertJson($data);
    }
}
