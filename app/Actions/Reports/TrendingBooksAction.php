<?php

namespace App\Actions\Reports;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;

class TrendingBooksAction
{
    /** @return Collection<int, array{book: Book, count: int}> */
    public function __invoke(?string $from, ?string $to): Collection
    {
        $orders = Order::query()->createdBetween($from, $to)->select('id');
        $counts = OrderItem::whereIn('order_id', $orders)
            ->selectRaw('book_id, count(*) as aggregate')->groupBy('book_id')
            ->orderByDesc('aggregate')->orderBy('book_id')->get();
        $books = Book::with('category')->findMany($counts->pluck('book_id'))->keyBy('id');

        return $counts->map(fn ($row) => ['book' => $books[$row->book_id], 'count' => (int) $row->aggregate]);
    }
}
