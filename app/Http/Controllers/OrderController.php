<?php

namespace App\Http\Controllers;

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\PlaceOrderAction;
use App\Actions\Orders\UploadPaymentProofAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UploadPaymentProofRequest;
use App\Http\Resources\OrderResource;
use App\Models\Book;
use App\Models\Order;
use App\Support\DueReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return OrderResource::collection(Order::with('items')->where('user_id', $request->user()->id)->latest('id')->get());
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('items'));
    }

    public function store(StoreOrderRequest $request, PlaceOrderAction $action)
    {
        $order = $action($request->user(), $request->validated());

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function destroy(Order $order, CancelOrderAction $action)
    {
        Gate::authorize('cancel', $order);
        $action($order);

        return response()->noContent();
    }

    public function paymentProof(UploadPaymentProofRequest $request, Order $order, UploadPaymentProofAction $action)
    {
        return new OrderResource($action($order, $request->file('proof')));
    }

    // Owner side: reshaped in Task 4.

    public function ownerIndex()
    {
        return Order::with('items.book')->latest('id')->paginate(30);
    }

    public function status(Request $r, Order $order)
    {
        $target = OrderStatus::from($r->validate(['status' => ['required', Rule::enum(OrderStatus::class)->only([OrderStatus::Shipped, OrderStatus::Received])]])['status']);

        return DB::transaction(function () use ($order, $target) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if ($order->status === $target) {
                return $order;
            }
            abort_unless($order->status->next() === $target, 409, $target === OrderStatus::Shipped ? __('Invalid transition.') : __('Ship the order first.'));

            if ($target === OrderStatus::Shipped) {
                $items = $order->items()->orderBy('book_id')->get();
                $books = Book::whereKey($items->pluck('book_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $shippedAt = now();
                // Verify every item before touching any stock.
                foreach ($items as $item) {
                    abort_if($item->return_date <= $shippedAt->toDateString(), 409, __('The return date of ":title" must be after the shipping date.', ['title' => $item->title]));
                    abort_if($books[$item->book_id]->stock < 1, 409, __('":title" is out of stock.', ['title' => $item->title]));
                }
                foreach ($items as $item) {
                    $book = $books[$item->book_id];
                    $book->decrement('stock');
                    DueReminder::onShipment($item, $order->user_id, $book->title, $shippedAt);
                }
                $order->shipped_at = $shippedAt;
            } else {
                $order->received_at = now();
            }
            $order->status = $target;
            $order->save();

            return $order;
        }, 3);
    }

    public function payment(Request $r, Order $order)
    {
        $order->payment_status = $r->validate(['payment_status' => ['required', Rule::enum(PaymentStatus::class)]])['payment_status'];
        $order->save();

        return $order;
    }

    public function returned(Order $order, int $item)
    {
        return DB::transaction(function () use ($order, $item) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $line = $order->items()->whereKey($item)->lockForUpdate()->firstOrFail();
            abort_unless($order->status === OrderStatus::Received, 409, __('Confirm delivery first.'));
            if (! $line->returned_at) {
                Book::whereKey($line->book_id)->increment('stock');
                $line->returned_at = now();
                $line->save();
            }

            return $line;
        }, 3);
    }
}
