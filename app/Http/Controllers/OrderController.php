<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Support\DueReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $r)
    {
        return Order::with('items.book')->when($r->user()->role !== UserRole::Owner, fn ($q) => $q->where('user_id', $r->user()->id))->latest('id')->paginate(30);
    }

    public function show(Request $r, Order $order)
    {
        $this->authorizeView($r, $order);

        return $order->load('items.book');
    }

    private function authorizeView(Request $r, Order $order): void
    {
        abort_unless($r->user()->role === UserRole::Owner || $r->user()->id == $order->user_id, 403);
    }

    public function store(Request $r)
    {
        abort_unless($r->user()->role === UserRole::Reader, 403);
        $data = $r->validate(['location' => 'required|string|max:255', 'payment_method' => 'required|in:cash,transfer',
            'payment_reference' => 'required_if:payment_method,transfer|nullable|string|max:255',
            'items' => 'required|array|list|min:1|max:50', 'items.*.book_id' => 'required|integer|distinct|exists:books,id',
            'items.*.quantity' => 'required|integer|min:1|max:10000', 'items.*.due_date' => 'required|date_format:Y-m-d|after:today']);

        return DB::transaction(function () use ($data, $r) {
            $books = Book::whereKey(array_column($data['items'], 'book_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lines = [];
            $cents = 0;
            foreach ($data['items'] as $line) {
                $book = $books->get($line['book_id']);
                if (! $book || $book->quantity < $line['quantity']) {
                    throw ValidationException::withMessages(['items' => __('Insufficient stock.')]);
                }
                $line['price'] = $book->price;
                $cents += (int) str_replace('.', '', $book->price) * $line['quantity'];
                $lines[] = $line;
            }
            $order = Order::create(['user_id' => $r->user()->id, 'location' => $data['location'], 'payment_method' => $data['payment_method'],
                'payment_reference' => $data['payment_reference'] ?? null, 'total' => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100)]);
            $order->items()->createMany($lines);
            foreach (User::where('role', UserRole::Owner)->pluck('id') as $owner) {
                DB::table('library_notifications')->insert(['user_id' => $owner, 'event_key' => 'order:'.$order->id,
                    'data' => json_encode(['type' => 'new_order', 'order_id' => $order->id]), 'created_at' => now()]);
            }

            return response()->json($order->refresh()->load('items.book'), 201);
        }, 3);
    }

    public function status(Request $r, Order $order)
    {
        $this->authorizeView($r, $order);
        $target = $r->validate(['status' => 'required|in:shipped,received'])['status'];
        abort_if($target === 'shipped' && $r->user()->role !== UserRole::Owner, 403);

        return DB::transaction(function () use ($order, $target) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status === $target) {
                return $order;
            }
            if ($target === 'shipped') {
                abort_unless($order->status === 'preparing', 409, __('Invalid transition.'));
                $items = $order->items()->orderBy('book_id')->get();
                $books = Book::whereKey($items->pluck('book_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $shippedAt = now();
                abort_if(
                    $items->contains(fn (OrderItem $item) => $item->due_date <= $shippedAt->toDateString()),
                    409,
                    __('All due dates must be after the shipping date.')
                );
                foreach ($items as $item) {
                    $book = $books[$item->book_id];
                    abort_if($book->quantity < $item->quantity, 409, __('Insufficient stock.'));
                    $book->decrement('quantity', $item->quantity);
                    DueReminder::onShipment($item, $order->user_id, $book->title, $shippedAt);
                }
                $order->shipped_at = $shippedAt;
            } else {
                abort_unless($order->status === 'shipped', 409, __('Ship the order first.'));
                $order->received_at = now();
            }
            $order->status = $target;
            $order->save();

            return $order;
        }, 3);
    }

    public function dueDate(Request $request, Order $order, int $item)
    {
        $this->authorizeView($request, $order);
        $data = $request->validate(['due_date' => 'required|date_format:Y-m-d|after:today']);

        return DB::transaction(function () use ($order, $item, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            abort_unless($order->status === 'preparing', 409, __('Only preparing orders can be rescheduled.'));
            $line = $order->items()->whereKey($item)->lockForUpdate()->firstOrFail();
            $line->update($data);

            return $line;
        }, 3);
    }

    public function payment(Request $r, Order $order)
    {
        $order->payment_status = $r->validate(['payment_status' => 'required|in:paid,unpaid'])['payment_status'];
        $order->save();

        return $order;
    }

    public function archive(Request $r)
    {
        return OrderItem::with('book')->whereIn('order_id', Order::select('id')->where('user_id', $r->user()->id)
            ->whereNotNull('shipped_at'))->latest('id')->paginate(50);
    }

    public function returned(Order $order, int $item)
    {
        return DB::transaction(function () use ($order, $item) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $line = $order->items()->whereKey($item)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === 'received', 409, __('Confirm delivery first.'));
            if (! $line->returned_at) {
                Book::whereKey($line->book_id)->increment('quantity', $line->quantity);
                $line->returned_at = now();
                $line->save();
            }

            return $line;
        }, 3);
    }
}
