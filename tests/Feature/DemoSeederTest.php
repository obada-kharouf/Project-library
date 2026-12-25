<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_the_demo_seeder_twice_keeps_data_consistent(): void
    {
        $other = User::factory()->create();
        $category = Category::create(['key' => 'other', 'ar' => 'أخرى', 'en' => 'Other']);
        $book = Book::create(['title' => 'Other book', 'category_id' => $category->id, 'author' => 'X', 'price' => 5, 'stock' => 1, 'desc_ar' => 'نص']);
        $otherOrder = Order::create(['user_id' => $other->id, 'address' => 'Campus', 'payment_method' => 'cash', 'total' => 5]);
        $otherOrder->items()->create(['book_id' => $book->id, 'title' => $book->title, 'price' => 5, 'return_date' => today()->addDays(5)->toDateString()]);
        $snapshot = fn () => Order::with('items')->find($otherOrder->id)->toArray();
        $before = $snapshot();

        // Demo data plus the rows created above.
        $expected = ['users' => 4, 'categories' => 7, 'books' => 31, 'orders' => 15, 'order_items' => 30, 'favorites' => 9, 'notifications' => 34];
        foreach ([1, 2] as $run) {
            $this->seed(DemoSeeder::class);
            foreach ($expected as $table => $count) {
                $this->assertSame($count, DB::table($table)->count(), "$table after run $run");
            }
        }

        $this->assertSame($before, $snapshot());
        $this->assertSame(3, Book::where('stock', 0)->count());

        foreach (Order::with('items')->get() as $order) {
            $this->assertSame($order->total, $order->items->sum('price'));
            $this->assertSame($order->status !== OrderStatus::Preparing, $order->shipped_at !== null);
            $this->assertSame($order->status === OrderStatus::Received, $order->received_at !== null);
            $this->assertTrue($order->shipped_at === null || $order->shipped_at->gt($order->created_at));
            $this->assertTrue($order->received_at === null || $order->received_at->gt($order->shipped_at));
            foreach ($order->items as $item) {
                $this->assertGreaterThan(($order->shipped_at ?? today())->toDateString(), $item->return_date);
                $this->assertLessThanOrEqual($order->created_at->copy()->addDays(90)->toDateString(), $item->return_date);
                $this->assertTrue($item->returned_at === null || ($order->received_at && $item->returned_at->gt($order->received_at) && $item->returned_at->isPast()));
            }
        }
    }
}
