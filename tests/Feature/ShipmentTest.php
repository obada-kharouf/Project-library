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

    public function test_reminders_start_after_receipt_and_come_once_per_order_per_day(): void
    {
        $this->travelTo(today()->setTime(10, 0));
        Sanctum::actingAs($this->owner);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertOk();
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertUnprocessable();
        $this->artisan('library:remind')->assertSuccessful();
        $this->assertSame([], $this->dueData());
        $this->patchJson($this->path.'/status', ['status' => 'received'])->assertOk();
        $this->artisan('library:remind')->assertSuccessful();
        $this->artisan('library:remind')->assertSuccessful();
        $sound = today()->addDay()->toDateString();
        $this->assertSame([[$sound, false]], $this->dueData());
        $this->travel(2)->days();
        $this->artisan('library:remind')->assertSuccessful();
        $this->assertSame([[$sound, false], [$sound, true]], $this->dueData());
    }

    public function test_reminder_skips_returned_items(): void
    {
        Sanctum::actingAs($this->owner);
        $this->patchJson($this->path.'/status', ['status' => 'shipped'])->assertOk();
        $this->patchJson($this->path.'/status', ['status' => 'received'])->assertOk();
        $this->postJson($this->returnPath)->assertOk();
        $this->artisan('library:remind')->assertSuccessful();
        $this->assertSame([[today()->addDays(3)->toDateString(), false]], $this->dueData());
    }

    /** [date, overdue] of the reader's due notifications, oldest first. */
    private function dueData(): array
    {
        return $this->reader->appNotifications()->where('type', 'due')->orderBy('id')->get()
            ->map(fn ($n) => [$n->data['date'], $n->data['overdue']])->all();
    }
}
