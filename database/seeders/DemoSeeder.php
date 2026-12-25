<?php

namespace Database\Seeders;

use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Demo accounts, orders, favorites and notifications. Running it again resets only those of the two demo readers. */
class DemoSeeder extends Seeder
{
    private const SEASON = 'Season of Migration to the North';

    private const PRINCE = 'The Little Prince';

    private const SAPIENS = 'Sapiens: A Brief History of Humankind';

    public function run(): void
    {
        $proofs = DB::transaction(function () {
            $this->call(CatalogDemoSeeder::class);

            $reader1 = $this->account('Demo Reader One', 'reader1@example.com', '0930000001', UserRole::Reader);
            $reader2 = $this->account('Demo Reader Two', 'reader2@example.com', '0930000002', UserRole::Reader);
            if (! User::where('role', UserRole::Owner)->exists()) {
                $this->account('Demo Owner', 'owner@example.com', '0930000009', UserRole::Owner);
            }

            $orders = Order::whereIn('user_id', [$reader1->id, $reader2->id])->get();
            OrderItem::whereIn('order_id', $orders->modelKeys())->delete();
            Order::whereKey($orders->modelKeys())->delete();

            AppNotification::whereIn('user_id', [$reader1->id, $reader2->id])->delete();
            foreach ([$reader1, $reader2] as $reader) {
                $this->notify($reader, NotificationType::Welcome, ['name' => $reader->name], today()->subDays(60)->setTime(8, 0));
            }

            $books = Book::whereHas('category', fn ($q) => $q->whereIn('key', ['science', 'novels', 'history', 'philosophy', 'children', 'biography']))
                ->get()->keyBy('title');

            // Oldest first, so that order ids follow the creation dates.
            $plan = [...array_map(fn ($o) => [$reader1, ...$o], $this->reader1Orders()), ...array_map(fn ($o) => [$reader2, ...$o], $this->reader2Orders())];
            usort($plan, fn ($a, $b) => $b[3][0] <=> $a[3][0]);
            foreach ($plan as $order) {
                $this->order($books, ...$order);
            }

            $this->favorites($books, $reader1, [self::PRINCE, self::SEASON, 'Cosmos', 'Palace Walk', "Sophie's World"]);
            $this->favorites($books, $reader2, [self::SAPIENS, 'The Muqaddimah', 'Treasure Island', 'Men in the Sun']);

            return $orders->pluck('payment_proof')->filter()->values()->all();
        });

        Storage::disk('public')->delete($proofs);
    }

    /**
     * Each order: payment method, payment status, [created, shipped, received] in days ago,
     * items as title => [return date in days from today, returned days ago].
     */
    private function reader1Orders(): array
    {
        return [
            // Preparing, every book in stock.
            [PaymentMethod::Cash, PaymentStatus::Unpaid, [1], [self::SEASON => [20], 'Long Walk to Freedom' => [20]]],
            // Preparing with an out-of-stock book: shipping it returns 409.
            [PaymentMethod::Transfer, PaymentStatus::Unpaid, [3], [self::PRINCE => [25], "Charlotte's Web" => [25]]],
            // Shipped.
            [PaymentMethod::Transfer, PaymentStatus::Paid, [6, 4], [self::SAPIENS => [24], 'Cosmos' => [24]]],
            // Received, one book due in 2 days.
            [PaymentMethod::Cash, PaymentStatus::Paid, [20, 18, 16], ['Palace Walk' => [2], 'The Days' => [10]]],
            // Received, one book 3 days overdue.
            [PaymentMethod::Transfer, PaymentStatus::Paid, [35, 33, 31], ['Crime and Punishment' => [-3], 'A Brief History of Time' => [-3, 5]]],
            // Received, everything returned.
            [PaymentMethod::Cash, PaymentStatus::Paid, [57, 55, 53], [self::SEASON => [-25, 27], self::PRINCE => [-25, 28], self::SAPIENS => [-25, 26]]],
        ];
    }

    private function reader2Orders(): array
    {
        return [
            [PaymentMethod::Cash, PaymentStatus::Unpaid, [2], [self::SEASON => [28], "Sophie's World" => [28]]],
            [PaymentMethod::Cash, PaymentStatus::Unpaid, [8, 5], [self::PRINCE => [22], 'One Hundred Years of Solitude' => [22]]],
            [PaymentMethod::Transfer, PaymentStatus::Paid, [14, 12, 10], [self::SAPIENS => [16], 'The Muqaddimah' => [16, 2]]],
            [PaymentMethod::Cash, PaymentStatus::Paid, [24, 22, 20], [self::SEASON => [-4, 6], 'Cosmos' => [-4, 6]]],
            [PaymentMethod::Transfer, PaymentStatus::Paid, [31, 29, 27], [self::PRINCE => [-9, 10], "Alice's Adventures in Wonderland" => [-9, 10]]],
            [PaymentMethod::Cash, PaymentStatus::Paid, [40, 38, 36], [self::SEASON => [-20, 26], self::SAPIENS => [-20, 25]]],
            [PaymentMethod::Transfer, PaymentStatus::Paid, [49, 47, 45], [self::PRINCE => [-30, 33], 'Cosmos' => [-30, 32]]],
            [PaymentMethod::Cash, PaymentStatus::Paid, [59, 57, 55], [self::SEASON => [-42, 44], 'Palace Walk' => [-42, 43]]],
        ];
    }

    /** Create the demo account, or reuse it when email, phone and role all match. Any other match belongs to someone else. */
    private function account(string $name, string $email, string $phone, UserRole $role): User
    {
        $matches = User::where('email', $email)->orWhere('phone', $phone)->get();
        $user = $matches->first() ?? new User(['name' => $name, 'email' => $email, 'phone' => $phone]);
        if ($user->exists && ($matches->count() > 1 || strtolower($user->email ?? '') !== $email || $user->phone !== $phone || $user->role !== $role)) {
            throw new RuntimeException("Demo account $email / $phone conflicts with an existing user. Nothing was changed.");
        }
        $user->forceFill(['role' => $role, 'password' => 'password', 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        return $user;
    }

    private function order(Collection $books, User $user, PaymentMethod $method, PaymentStatus $payment, array $daysAgo, array $items): void
    {
        $at = fn (?int $days, int $hour) => $days === null ? null : today()->subDays($days)->setTime($hour, 0);
        $created = $at($daysAgo[0], 9);
        $shipped = $at($daysAgo[1] ?? null, 11);
        $received = $at($daysAgo[2] ?? null, 14);

        $order = new Order;
        $order->forceFill([
            'user_id' => $user->id,
            'address' => 'Damascus, Mazzeh, University Street',
            'payment_method' => $method,
            'payment_status' => $payment,
            'status' => $received ? OrderStatus::Received : ($shipped ? OrderStatus::Shipped : OrderStatus::Preparing),
            'total' => array_sum(array_map(fn ($title) => $books[$title]->price, array_keys($items))),
            'shipped_at' => $shipped,
            'received_at' => $received,
            'created_at' => $created,
            'updated_at' => $received ?? $shipped ?? $created,
        ])->save();

        foreach ($items as $title => $dates) {
            $book = $books[$title];
            $order->items()->make()->forceFill([
                'book_id' => $book->id,
                'title' => $book->title,
                'title_ar' => $book->title_ar,
                'cover' => $book->cover,
                'price' => $book->price,
                'return_date' => today()->addDays($dates[0])->toDateString(),
                'returned_at' => $at($dates[1] ?? null, 16),
            ])->save();
        }

        $this->orderNotifications($order, $user);
    }

    private function orderNotifications(Order $order, User $user): void
    {
        $data = ['order_id' => $order->id];
        if ($order->shipped_at) {
            $this->notify($user, NotificationType::Ship, $data, $order->shipped_at);
        }
        if ($order->received_at) {
            $this->notify($user, NotificationType::Recv, $data, $order->received_at);
        }
        if ($order->payment_status === PaymentStatus::Paid) {
            // Transfers are confirmed just before shipping, cash just after delivery.
            $paidAt = $order->payment_method === PaymentMethod::Transfer ? $order->shipped_at->copy()->subHour() : $order->received_at->copy()->addHour();
            $this->notify($user, NotificationType::Pay, $data, $paidAt);
        }

        // Yesterday's reminder, so library:remind can still add today's.
        $yesterday = today()->subDay();
        $date = $order->items()->whereNull('returned_at')->where('return_date', '<=', $yesterday->copy()->addDays(3)->toDateString())->min('return_date');
        if ($order->received_at && $date) {
            $day = $yesterday->toDateString();
            $this->notify($user, NotificationType::Due, $data + ['date' => $date, 'overdue' => $date < $day], $yesterday->setTime(9, 0), "due:{$order->id}:{$day}");
        }
    }

    /** Notifications older than a week are already read. */
    private function notify(User $user, NotificationType $type, array $data, CarbonInterface $at, ?string $eventKey = null): void
    {
        $user->appNotifications()->make()->forceFill([
            'type' => $type,
            'data' => $data,
            'event_key' => $eventKey,
            'read_at' => $at->lt(today()->subWeek()) ? $at->copy()->addHours(2) : null,
            'created_at' => $at,
        ])->save();
    }

    private function favorites(Collection $books, User $user, array $titles): void
    {
        $user->favoriteBooks()->sync(array_map(fn ($title) => $books[$title]->id, $titles));
    }
}
