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
        $items = $books->map(fn ($b, $i) => ['book_id' => $b->id, 'quantity' => 1, 'due_date' => today()->addDays($i ? 3 : 1)->toDateString()])->all();
        $request = ['location' => 'Campus', 'payment_method' => 'cash', 'items' => $items, 'total' => 0];
        $this->postJson('/api/orders', ['items' => []] + $request)->assertUnprocessable();
        $invalid = $request;
        $invalid['items'][0]['due_date'] = today()->toDateString();
        $this->postJson('/api/orders', $invalid)->assertUnprocessable();
        $this->postJson('/api/orders', ['payment_method' => 'transfer'] + $request)->assertUnprocessable();
        $order = $this->postJson('/api/orders', $request)->assertCreated()->assertJsonPath('total', '2.00')->assertJsonPath('status', 'preparing')->json();
        $path = '/api/orders/'.$order['id'];
        $second = $this->postJson('/api/orders', $request)->assertCreated()->json('id');
        $this->getJson('/api/orders')->assertJsonCount(2, 'data');
        $this->patchJson($path.'/status', ['status' => 'shipped'])->assertForbidden();
        $this->patchJson($path.'/payment', ['payment_status' => 'paid'])->assertForbidden();
        $this->patchJson($path.'/status', ['status' => 'received'])->assertConflict();
        $favorite = '/api/favorites/'.$books[0]->id;
        $this->putJson($favorite)->assertNoContent();
        $this->putJson($favorite)->assertNoContent();
        $this->getJson('/api/favorites')->assertJsonCount(1, 'data');
        $this->deleteJson($favorite)->assertNoContent();
        $this->patchJson('/api/me', ['name' => 'New name', 'role' => UserRole::Owner])->assertOk()->assertJsonPath('name', 'New name')->assertJsonPath('role', 'reader');
        Sanctum::actingAs($other);
        $this->getJson($path)->assertForbidden();
        $this->patchJson($path.'/status', ['status' => 'received'])->assertForbidden();
        $this->patchJson($path.'/payment', ['payment_status' => 'paid'])->assertForbidden();
        $this->postJson($path.'/items/'.$order['items'][0]['id'].'/return')->assertForbidden();
        $this->postJson('/api/owner/categories', ['key' => 'x', 'ar' => 'x', 'en' => 'x'])->assertForbidden();
        $this->patchJson('/api/books/'.$books[0]->id, ['quantity' => 999])->assertStatus(405);
        $this->assertEquals(1, $books[0]->fresh()->stock);
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'unpaid', 'status' => 'preparing']);
        $this->getJson('/api/orders')->assertJsonCount(0, 'data');
        Sanctum::actingAs($owner);
        $this->getJson('/api/notifications')->assertJsonCount(2, 'data');
        $this->getJson('/api/orders')->assertJsonCount(2, 'data');
        $this->patchJson($path.'/status', ['status' => 'shipped'])->assertOk();
        $this->patchJson($path.'/status', ['status' => 'shipped'])->assertOk();
        $this->patchJson('/api/orders/'.$second.'/status', ['status' => 'shipped'])->assertConflict();
        $this->assertEquals(0, $books[0]->fresh()->stock);
        $this->patchJson($path.'/payment', ['payment_status' => 'paid'])->assertOk()->assertJsonPath('payment_status', 'paid');
        $period = '?from='.today()->toDateString().'&to='.today()->toDateString();
        $this->getJson('/api/reports/orders'.$period)->assertJsonPath('total', 2)->assertJsonPath('by_status.shipped', 1);
        $this->getJson('/api/reports/borrowed-books'.$period)->assertJsonPath('copies', 2);
        $yesterday = today()->subDay()->toDateString();
        $this->getJson("/api/reports/orders?from=$yesterday&to=$yesterday")->assertJsonPath('total', 0);
        $this->getJson("/api/reports/borrowed-books?from=$yesterday&to=$yesterday")->assertJsonPath('copies', 0);
        Sanctum::actingAs($reader);
        $this->patchJson($path.'/status', ['status' => 'received'])->assertOk();
        $this->getJson('/api/me/archive')->assertJsonCount(2, 'data');
        $this->artisan('library:remind')->assertSuccessful();
        $this->artisan('library:remind')->assertSuccessful();
        $this->getJson('/api/notifications')->assertJsonCount(2, 'data')->assertJsonFragment(['days_remaining' => 1])->assertJsonFragment(['days_remaining' => 3]);
        Sanctum::actingAs($owner);
        $line = $path.'/items/'.$order['items'][0]['id'].'/return';
        $this->postJson($line)->assertOk();
        $this->postJson($line)->assertOk();
        $this->assertEquals(1, $books[0]->fresh()->stock);
        Sanctum::actingAs($other);
        $this->getJson('/api/me/archive')->assertJsonCount(0,'data');
    }
}
