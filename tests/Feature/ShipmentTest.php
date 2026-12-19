<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    private User $reader;
    private User $owner;
    private Book $book;
    private Book $second;
    private string $path;
    private string $returnPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(8, 30));
        $this->reader = User::factory()->create();
        $this->owner = User::factory()->create(['role' => UserRole::Owner]);
        $category = Category::create(['key' => 'science', 'ar' => 'علوم', 'en' => 'Science']);
        $details = ['author' => 'Noor', 'price' => 1, 'stock' => 3, 'desc_ar' => 'Example'];
        $this->book = $category->books()->create(['title' => 'Light'] + $details);
        $this->second = $category->books()->create(['title' => 'Sound'] + $details);
        Sanctum::actingAs($this->reader);
        $order = $this->postJson('/api/orders', [
            'address' => 'Campus',
            'payment_method' => 'transfer',
            'items' => [
                ['book_id' => $this->book->id, 'return_date' => today()->addDays(3)->toDateString()],
                ['book_id' => $this->second->id, 'return_date' => today()->addDay()->toDateString()],
            ],
        ])->assertCreated()->assertJsonPath('total', 2)->json();
        $this->path = '/api/owner/orders/'.$order['id'];
        $line = collect($order['items'])->firstWhere('book_id', $this->second->id);
        $this->returnPath = $this->path.'/items/'.$line['id'].'/return';
    }

    public function test_shipment_after_the_daily_run_sends_each_due_reminder_once(): void
    {
        $this->travelTo(today()->setTime(9, 0));
        $this->artisan('library:remind')->assertSuccessful();
        $this->travel(1)->hours();
        Sanctum::actingAs($this->owner);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertOk();
        $this->assertDatabaseCount('library_notifications', 2);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertUnprocessable();
        $this->artisan('library:remind')->assertSuccessful();
        Sanctum::actingAs($this->reader);
        $this->getJson('/api/notifications')->assertJsonCount(2, 'data')
            ->assertJsonFragment(['days_remaining' => 1, 'title' => 'Sound'])
            ->assertJsonFragment(['days_remaining' => 3, 'title' => 'Light']);
        $this->travel(2)->days();
        $this->artisan('library:remind')->assertSuccessful();
        $this->getJson('/api/notifications')->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.data.days_remaining', 1)->assertJsonPath('data.0.data.title', 'Light');
    }

    public function test_early_shipment_waits_for_schedule_and_skips_returns(): void
    {
        Sanctum::actingAs($this->owner);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertOk();
        $this->assertDatabaseCount('library_notifications', 0);
        $this->patchJson($this->path.'/status', ['status' => 'received'])->assertOk();
        $this->postJson($this->returnPath)->assertOk();
        $this->travelTo(today()->setTime(9, 0));
        $this->artisan('library:remind')->assertSuccessful();
        Sanctum::actingAs($this->reader);
        $this->getJson('/api/notifications')->assertJsonCount(1, 'data')->assertJsonPath('data.0.data.title', 'Light');
    }
}
