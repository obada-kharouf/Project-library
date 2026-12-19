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
    private string $datePath;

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
            'location' => 'Campus',
            'payment_method' => 'transfer',
            'payment_reference' => 'TEST-123',
            'items' => [
                ['book_id' => $this->book->id, 'quantity' => 2, 'due_date' => today()->addDays(3)->toDateString()],
                ['book_id' => $this->second->id, 'quantity' => 1, 'due_date' => today()->addDay()->toDateString()],
            ],
        ])->assertCreated()->assertJsonPath('total', '3.00')->json();
        $this->path = '/api/orders/'.$order['id'];
        $line = collect($order['items'])->firstWhere('book_id', $this->second->id);
        $this->datePath = $this->path.'/items/'.$line['id'].'/due-date';
    }

    public function test_stale_order_is_blocked_until_its_reader_corrects_the_date(): void
    {
        Sanctum::actingAs($this->owner);
        $this->getJson($this->path)->assertJsonPath('payment_reference', 'TEST-123');
        $this->getJson('/api/orders')->assertJsonPath('data.0.payment_reference', 'TEST-123');
        $this->travel(1)->days();
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertConflict();
        $this->travel(1)->days();
        $this->patchJson($this->path.'/status', ['status' => 'shipped'], ['Accept-Language' => 'ar'])
            ->assertConflict()->assertJsonFragment(['message' => __('All due dates must be after the shipping date.', [], 'ar')]);
        $this->getJson($this->path)->assertJsonPath('status', 'preparing')->assertJsonPath('shipped_at', null);
        $this->assertSame(3, $this->book->fresh()->stock);
        $this->assertSame(3, $this->second->fresh()->stock);
        $this->assertDatabaseCount('library_notifications', 1);

        $data = ['due_date' => today()->addDays(5)->toDateString()];
        $this->patchJson($this->datePath, $data)->assertForbidden();
        Sanctum::actingAs(User::factory()->create());
        $this->patchJson($this->datePath, $data)->assertForbidden();
        Sanctum::actingAs($this->reader);
        $this->patchJson($this->datePath, ['due_date' => today()->toDateString()])->assertUnprocessable();
        $this->patchJson($this->path.'/items/999999/due-date', $data)->assertNotFound();
        $this->patchJson($this->datePath, $data + ['quantity' => 10])->assertOk()
            ->assertJsonPath('due_date', $data['due_date'])->assertJsonPath('quantity', 1);
        Sanctum::actingAs($this->owner);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertOk();
        $this->assertSame(1, $this->book->fresh()->stock);
        $this->assertSame(2, $this->second->fresh()->stock);
        Sanctum::actingAs($this->reader);
        $this->patchJson($this->datePath, $data)->assertConflict();
    }

    public function test_shipment_after_the_daily_run_sends_each_due_reminder_once(): void
    {
        $this->travelTo(today()->setTime(9, 0));
        $this->artisan('library:remind')->assertSuccessful();
        $this->travel(1)->hours();
        Sanctum::actingAs($this->owner);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertOk();
        $this->assertDatabaseCount('library_notifications', 3);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertOk();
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
        $this->assertDatabaseCount('library_notifications', 1);
        $this->patchJson($this->path.'/status', ['status' => 'received'])->assertOk();
        $this->postJson(str_replace('due-date', 'return', $this->datePath))->assertOk();
        $this->travelTo(today()->setTime(9, 0));
        $this->artisan('library:remind')->assertSuccessful();
        Sanctum::actingAs($this->reader);
        $this->getJson('/api/notifications')->assertJsonCount(1, 'data')->assertJsonPath('data.0.data.title', 'Light');
    }
}
