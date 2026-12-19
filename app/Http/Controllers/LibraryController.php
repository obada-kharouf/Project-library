<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Book;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    public function favorites(Request $r)
    {
        return Book::with('category')->whereIn('id', DB::table('favorites')->select('book_id')->where('user_id', $r->user()->id))->orderBy('id')->paginate(50);
    }

    public function favorite(Request $r, Book $book)
    {
        $key = ['user_id' => $r->user()->id, 'book_id' => $book->id];
        if ($r->isMethod('delete')) {
            DB::table('favorites')->where($key)->delete();
        } else {
            DB::table('favorites')->insertOrIgnore($key);
        }

        return response()->noContent();
    }

    public function notifications(Request $r)
    {
        return DB::table('library_notifications')->where('user_id', $r->user()->id)->latest('id')->paginate(50)
            ->through(function ($row) {
                $row->data = json_decode($row->data, true);

                return $row;
            });
    }

    public function reports(Request $r, string $report)
    {
        $period = $r->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);
        $start = CarbonImmutable::parse($period['from']);
        $end = CarbonImmutable::parse($period['to'])->addDay();
        if ($report === 'borrowed-books') {
            $count = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('shipped_at', '>=', $start)->where('shipped_at', '<', $end)->count();

            return $period + ['copies' => (int) $count];
        }
        $counts = Order::where('created_at', '>=', $start)->where('created_at', '<', $end)->selectRaw('status, count(*) as amount')
            ->groupBy('status')->pluck('amount', 'status')->all();

        return $period + ['total' => array_sum($counts), 'by_status' => $counts + array_fill_keys(array_column(OrderStatus::cases(), 'value'), 0)];
    }
}
