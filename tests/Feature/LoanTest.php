<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_lifecycle_permissions_reminders_and_reports(): void
    {
        $reader = User::factory()->create();
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $other = User::factory()->create();
        $category = Category::create(['key' => 'fiction', 'ar' => 'خيال', 'en' => 'Fiction']);
        $books = collect(['First', 'Second'])->map(fn ($name) => Book::create(['title' => $name, 'category_id' => $category->id, 'author' => 'A', 'price' => 1, 'stock' => 1, 'desc_ar' => 'Sample']));
        Sanctum::actingAs($reader);
        $items = $books->map(fn ($b, $i) => ['book_id' => $b->id, 'return_date' => today()->addDays($i ? 3 : 1)->toDateString()])->all();
        $request = ['address' => 'Campus', 'payment_method' => 'cash', 'items' => $items, 'total' => 0];
        $this->postJson('/api/orders', ['items' => []] + $request)->assertUnprocessable();
        $invalid = $request;
        $invalid['items'][0]['return_date'] = today()->toDateString();
        $this->postJson('/api/orders', $invalid)->assertUnprocessable();
        $order = $this->postJson('/api/orders', $request)->assertCreated()->assertJsonPath('total', 2)->assertJsonPath('status', 'preparing')->json();
        $path = '/api/orders/'.$order['id'];
        $ownerPath = '/api/owner/orders/'.$order['id'];
        $second = $this->postJson('/api/orders', $request)->assertCreated()->json('id');
        $this->getJson('/api/orders')->assertJsonCount(2);
        $this->patchJson($ownerPath.'/status', ['status' => 'shipped'])->assertForbidden();
        $this->patchJson($ownerPath.'/payment', ['payment_status' => 'paid'])->assertForbidden();
        $this->patchJson($ownerPath.'/status', ['status' => 'received'])->assertForbidden();
        $favorite = '/api/favorites/'.$books[0]->id;
        $this->putJson($favorite)->assertNoContent();
        $this->putJson($favorite)->assertNoContent();
        $this->getJson('/api/favorites')->assertJsonCount(1, 'data');
        $this->deleteJson($favorite)->assertNoContent();
        $this->patchJson('/api/me', ['name' => 'New name', 'role' => UserRole::Owner])->assertOk()->assertJsonPath('name', 'New name')->assertJsonPath('role', 'reader');
        Sanctum::actingAs($other);
        $this->getJson($path)->assertForbidden();
        $this->patchJson($ownerPath.'/status', ['status' => 'received'])->assertForbidden();
        $this->patchJson($ownerPath.'/payment', ['payment_status' => 'paid'])->assertForbidden();
        $this->postJson($ownerPath.'/items/'.$order['items'][0]['id'].'/return')->assertForbidden();
        $this->postJson('/api/owner/categories', ['key' => 'x', 'ar' => 'x', 'en' => 'x'])->assertForbidden();
        $this->patchJson('/api/books/'.$books[0]->id, ['quantity' => 999])->assertStatus(405);
        $this->assertEquals(1, $books[0]->fresh()->stock);
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'unpaid', 'status' => 'preparing']);
        $this->getJson('/api/orders')->assertJsonCount(0);
        Sanctum::actingAs($owner);
        $this->getJson('/api/owner/orders')->assertJsonCount(2);
        $this->patchJson($ownerPath.'/status', ['status' => 'shipped'])->assertOk();
        $this->patchJson($ownerPath.'/status', ['status' => 'shipped'])->assertUnprocessable();
        $this->patchJson('/api/owner/orders/'.$second.'/status', ['status' => 'shipped'])->assertConflict();
        $this->assertEquals(0, $books[0]->fresh()->stock);
        $this->patchJson($ownerPath.'/payment', ['payment_status' => 'paid'])->assertOk()->assertJsonPath('payment_status', 'paid');
        $period = '?from='.today()->toDateString().'&to='.today()->toDateString();
        $this->getJson('/api/reports/orders'.$period)->assertJsonPath('total', 2)->assertJsonPath('by_status.shipped', 1);
        $this->getJson('/api/reports/borrowed-books'.$period)->assertJsonPath('copies', 2);
        $yesterday = today()->subDay()->toDateString();
        $this->getJson("/api/reports/orders?from=$yesterday&to=$yesterday")->assertJsonPath('total', 0);
        $this->getJson("/api/reports/borrowed-books?from=$yesterday&to=$yesterday")->assertJsonPath('copies', 0);
        $this->patchJson($ownerPath.'/status', ['status' => 'received'])->assertOk();
        Sanctum::actingAs($reader);
        $this->artisan('library:remind')->assertSuccessful();
        $this->artisan('library:remind')->assertSuccessful();
        $this->getJson('/api/notifications')->assertJsonCount(2, 'data')->assertJsonFragment(['days_remaining' => 1])->assertJsonFragment(['days_remaining' => 3]);
        Sanctum::actingAs($owner);
        $line = $ownerPath.'/items/'.$order['items'][0]['id'].'/return';
        $this->postJson($line)->assertOk();
        $this->postJson($line)->assertOk();
        $this->assertEquals(1, $books[0]->fresh()->stock);
    }
}
