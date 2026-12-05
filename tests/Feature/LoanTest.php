<?php

namespace Tests\Feature;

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
        $owner = User::factory()->create(['role' => 'owner']);
        $other = User::factory()->create();
        $category = Category::create(['name' => 'Fiction']);
        $books = collect(['First', 'Second'])->map(fn ($name) => Book::create(['title' => $name, 'category_id' => $category->id, 'author' => 'A', 'price' => '1.05', 'quantity' => 1, 'description' => 'Sample']));
        Sanctum::actingAs($reader);
        $items = $books->map(fn ($b, $i) => ['book_id' => $b->id, 'quantity' => 1, 'due_date' => today()->addDays($i ? 3 : 1)->toDateString()])->all();
        $request = ['location' => 'Campus', 'payment_method' => 'cash', 'items' => $items, 'total' => 0];
        $this->postJson('/api/v1/orders', ['items' => []] + $request)->assertUnprocessable();
        $invalid = $request;
        $invalid['items'][0]['due_date'] = today()->toDateString();
        $this->postJson('/api/v1/orders', $invalid)->assertUnprocessable();
        $this->postJson('/api/v1/orders', ['payment_method' => 'transfer'] + $request)->assertUnprocessable();
        $order = $this->postJson('/api/v1/orders', $request)->assertCreated()->assertJsonPath('total', '2.10')->assertJsonPath('status', 'preparing')->json();
        $path = '/api/v1/orders/'.$order['id'];
        $second = $this->postJson('/api/v1/orders', $request)->assertCreated()->json('id');
        $this->getJson('/api/v1/orders')->assertJsonCount(2, 'data');
        $this->patchJson($path.'/status', ['status' => 'shipped'])->assertForbidden();
        $this->patchJson($path.'/payment', ['payment_status' => 'paid'])->assertForbidden();
        $this->patchJson($path.'/status', ['status' => 'received'])->assertConflict();
        $favorite = '/api/v1/favorites/'.$books[0]->id;
        $this->putJson($favorite)->assertNoContent();
        $this->putJson($favorite)->assertNoContent();
        $this->getJson('/api/v1/favorites')->assertJsonCount(1, 'data');
        $this->deleteJson($favorite)->assertNoContent();
        $this->patchJson('/api/v1/me', ['name' => 'New name', 'role' => 'owner'])->assertOk()->assertJsonPath('name', 'New name')->assertJsonPath('role', 'borrower');
        Sanctum::actingAs($other);
        $this->getJson($path)->assertForbidden();
        $this->patchJson($path.'/status', ['status' => 'received'])->assertForbidden();
        $this->patchJson($path.'/payment', ['payment_status' => 'paid'])->assertForbidden();
        $this->postJson($path.'/items/'.$order['items'][0]['id'].'/return')->assertForbidden();
        $this->postJson('/api/v1/categories', ['name' => 'Unauthorized'])->assertForbidden();
        $this->patchJson('/api/v1/books/'.$books[0]->id, ['quantity' => 999])->assertStatus(405);
        $this->assertEquals(1, $books[0]->fresh()->quantity);
        $this->assertDatabaseHas('orders', ['id' => $order['id'], 'payment_status' => 'unpaid', 'status' => 'preparing']);
        $this->getJson('/api/v1/orders')->assertJsonCount(0, 'data');
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/notifications')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/orders')->assertJsonCount(2, 'data');
        $this->patchJson($path.'/status', ['status' => 'shipped'])->assertOk();
        $this->patchJson($path.'/status', ['status' => 'shipped'])->assertOk();
        $this->patchJson('/api/v1/orders/'.$second.'/status', ['status' => 'shipped'])->assertConflict();
        $this->assertEquals(0, $books[0]->fresh()->quantity);
        $this->patchJson($path.'/payment', ['payment_status' => 'paid'])->assertOk()->assertJsonPath('payment_status', 'paid');
        $period = '?from='.today()->toDateString().'&to='.today()->toDateString();
        $this->getJson('/api/v1/reports/orders'.$period)->assertJsonPath('total', 2)->assertJsonPath('by_status.shipped', 1);
        $this->getJson('/api/v1/reports/borrowed-books'.$period)->assertJsonPath('copies', 2);
        $yesterday = today()->subDay()->toDateString();
        $this->getJson("/api/v1/reports/orders?from=$yesterday&to=$yesterday")->assertJsonPath('total', 0);
        $this->getJson("/api/v1/reports/borrowed-books?from=$yesterday&to=$yesterday")->assertJsonPath('copies', 0);
        Sanctum::actingAs($reader);
        $this->patchJson($path.'/status', ['status' => 'received'])->assertOk();
        $this->getJson('/api/v1/me/archive')->assertJsonCount(2, 'data');
        $this->artisan('library:remind')->assertSuccessful();
        $this->artisan('library:remind')->assertSuccessful();
        $this->getJson('/api/v1/notifications')->assertJsonCount(2, 'data')->assertJsonFragment(['days_remaining' => 1])->assertJsonFragment(['days_remaining' => 3]);
        Sanctum::actingAs($owner);
        $line = $path.'/items/'.$order['items'][0]['id'].'/return';
        $this->postJson($line)->assertOk();
        $this->postJson($line)->assertOk();
        $this->assertEquals(1, $books[0]->fresh()->quantity);
        Sanctum::actingAs($other);
        $this->getJson('/api/v1/me/archive')->assertJsonCount(0,'data');
    }
}
