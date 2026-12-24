<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FavoritesReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_favorites_trending_and_orders_report(): void
    {
        $reader = User::factory()->create();
        $owner = User::factory()->create(['role' => UserRole::Owner]);
        $category = Category::create(['key' => 'fiction', 'ar' => 'خيال', 'en' => 'Fiction']);
        [$a, $b, $c] = collect(['A', 'B', 'C'])->map(fn ($t) => Book::create(['title' => $t, 'category_id' => $category->id, 'author' => 'X', 'price' => 5, 'stock' => 3, 'desc_ar' => 'نص']))->all();

        // Favorites: idempotent add/remove, plain array of books.
        Sanctum::actingAs($reader);
        $this->postJson("/api/favorites/{$b->id}")->assertNoContent();
        $this->postJson("/api/favorites/{$b->id}")->assertNoContent();
        $this->getJson('/api/favorites')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.id', $b->id)->assertJsonPath('0.category', 'fiction')->assertJsonStructure([['id', 'title', 'cover', 'price', 'stock']]);
        $this->deleteJson("/api/favorites/{$b->id}")->assertNoContent();
        $this->deleteJson("/api/favorites/{$b->id}")->assertNoContent();
        $this->getJson('/api/favorites')->assertExactJson([]);

        // Orders: today A+B (shipped, paid) and B+C; 10 days ago A.
        $order = fn (array $books, $createdAt) => tap(Order::create(['user_id' => $reader->id, 'address' => 'Campus', 'payment_method' => 'cash', 'total' => 10]), function ($o) use ($books, $createdAt) {
            foreach ($books as $book) {
                $o->items()->create(['book_id' => $book->id, 'title' => $book->title, 'price' => 5, 'return_date' => today()->addDays(5)->toDateString()]);
            }
            $o->forceFill(['created_at' => $createdAt])->save();
        });
        $order([$a, $b], now())->forceFill(['status' => OrderStatus::Shipped, 'payment_status' => PaymentStatus::Paid])->save();
        $order([$b, $c], now());
        $order([$a], now()->subDays(10));
        $today = today()->toDateString();

        $this->getJson("/api/stats/trending?from=$today&to=$today")->assertOk()->assertJsonCount(3)
            ->assertJsonPath('0.book.id', $b->id)->assertJsonPath('0.count', 2)
            ->assertJsonPath('1.book.id', $a->id)->assertJsonPath('1.count', 1)
            ->assertJsonPath('2.book.id', $c->id)->assertJsonPath('2.count', 1);
        // Tie (A and B both 2): lower book id first.
        $this->getJson('/api/stats/trending')->assertJsonPath('0.book.id', $a->id)->assertJsonPath('0.count', 2)->assertJsonPath('1.book.id', $b->id)->assertJsonPath('1.count', 2);
        $this->getJson('/api/stats/trending?from=2000-01-01&to=2000-01-02')->assertExactJson([]);

        // Owner report; a reader is refused.
        $this->getJson('/api/owner/reports/orders')->assertForbidden();
        Sanctum::actingAs($owner);
        $this->getJson("/api/owner/reports/orders?from=$today&to=$today")->assertExactJson([
            'from' => $today, 'to' => $today, 'total' => 2,
            'by_status' => ['preparing' => 1, 'shipped' => 1, 'received' => 0],
            'by_payment_status' => ['unpaid' => 1, 'paid' => 1],
        ]);
        $this->getJson('/api/owner/reports/orders?from=2000-01-01&to=2000-01-01')->assertExactJson([
            'from' => '2000-01-01', 'to' => '2000-01-01', 'total' => 0,
            'by_status' => ['preparing' => 0, 'shipped' => 0, 'received' => 0],
            'by_payment_status' => ['unpaid' => 0, 'paid' => 0],
        ]);
        $yesterday = today()->subDay()->toDateString();
        $this->getJson("/api/owner/reports/orders?to=$yesterday")->assertOk()
            ->assertJsonPath('from', null)->assertJsonPath('to', $yesterday)->assertJsonPath('total', 1);
        $this->getJson("/api/owner/reports/orders?from=$today&to=$yesterday")->assertUnprocessable()->assertJsonValidationErrors('to');
    }
}
