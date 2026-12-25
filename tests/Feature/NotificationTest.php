<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notifications_flow(): void
    {
        Mail::fake();
        $this->travelTo(today()->setTime(8, 0));
        $owners = User::factory()->count(2)->create(['role' => UserRole::Owner]);
        $other = User::factory()->create();

        // welcome
        $reader = User::factory()->create(['name' => 'Sara', 'phone' => '0999000003', 'email_verified_at' => null]);
        $this->postJson('/api/auth/otp/verify', ['phone' => '0999000003', 'code' => $reader->issueOtp()])->assertOk();
        $this->assertNotification($reader, 'welcome', 'Welcome, Sara', 'Your account is verified. You can now borrow books.',
            'أهلاً بك يا Sara', 'تم توثيق حسابك، ويمكنك الآن استعارة الكتب.');

        // new_order goes to every owner
        $category = Category::create(['key' => 'science', 'ar' => 'علوم', 'en' => 'Science']);
        $book = $category->books()->create(['title' => 'Light', 'author' => 'Noor', 'price' => 1, 'stock' => 3, 'desc_ar' => 'Example']);
        $returnDate = today()->addDays(5)->toDateString();
        Sanctum::actingAs($reader);
        $order = $this->postJson('/api/orders', ['address' => 'Campus', 'payment_method' => 'cash', 'items' => [['book_id' => $book->id, 'return_date' => $returnDate]]])
            ->assertCreated()->json();
        $code = $order['code'];
        foreach ($owners as $owner) {
            $this->assertNotification($owner, 'new_order', 'New order', "Order $code from Sara is waiting to be prepared.",
                'طلب جديد', "الطلب $code من Sara بانتظار التحضير.");
        }

        // ship, pay, recv
        $path = '/api/owner/orders/'.$order['id'];
        $this->patchAsOwner($owners[0], $path.'/status', ['status' => 'shipped']);
        $this->assertNotification($reader, 'ship', 'On its way to you', "Your order $code has been shipped.",
            'في الطريق إليك', "تم إرسال طلبك $code.");
        $this->patchAsOwner($owners[0], $path.'/payment', ['payment_status' => 'paid']);
        $this->assertNotification($reader, 'pay', 'Payment confirmed', "The library confirmed the payment for your order $code.",
            'تم تأكيد الدفع', "أكدت المكتبة استلام قيمة طلبك $code.");
        $this->patchAsOwner($owners[0], $path.'/status', ['status' => 'received']);
        $this->assertNotification($reader, 'recv', 'Order delivered', "Your order $code has been delivered. Enjoy reading!",
            'تم تسليم طلبك', "تم تسليم طلبك $code. قراءة ممتعة!");

        // due: not 5 days before, once per day from 3 days before, overdue only after the date, stops after the return
        $this->remindTwice($reader, 0);
        $this->travel(2)->days();
        $this->remindTwice($reader, 1);
        $this->assertNotification($reader, 'due', 'Return date is near', "The nearest return date in your order $code is $returnDate.",
            'اقترب موعد الإرجاع', "أقرب موعد إرجاع في طلبك $code هو $returnDate.");
        $this->travel(3)->days();
        $this->remindTwice($reader, 2);
        $this->assertNotification($reader, 'due', 'Return date is near', "The nearest return date in your order $code is $returnDate.",
            'اقترب موعد الإرجاع', "أقرب موعد إرجاع في طلبك $code هو $returnDate.");
        $this->travel(1)->days();
        $this->remindTwice($reader, 3);
        $this->assertNotification($reader, 'due', 'Return is overdue', "One or more books in your order $code are overdue ($returnDate). Please return them to the library.",
            'تأخرت عن موعد الإرجاع', "فات موعد إرجاع كتاب أو أكثر من طلبك $code ($returnDate). يرجى إعادتها إلى المكتبة.");
        Sanctum::actingAs($owners[0]);
        $this->postJson($path.'/items/'.$order['items'][0]['id'].'/return')->assertOk();
        $this->travel(1)->days();
        $this->remindTwice($reader, 3);

        // Nobody else received anything.
        $this->assertSame(0, $other->appNotifications()->count());
        $this->assertSame([1, 1], $owners->map(fn ($o) => $o->appNotifications()->count())->all());
        $this->assertSame(7, $reader->appNotifications()->count());

        // read and read-all touch only the user's own notifications
        Sanctum::actingAs($reader);
        $id = $this->getJson('/api/notifications')->assertOk()->assertJsonCount(7)->json('0.id');
        $foreign = $owners[0]->appNotifications()->first();
        $this->postJson("/api/notifications/{$foreign->id}/read")->assertNotFound();
        $this->postJson('/api/notifications/999999/read')->assertNotFound();
        $this->postJson("/api/notifications/$id/read")->assertNoContent();
        $this->postJson("/api/notifications/$id/read")->assertNoContent();
        $this->getJson('/api/notifications')->assertJsonPath('0.read', true)->assertJsonPath('1.read', false);
        $this->postJson('/api/notifications/read-all')->assertNoContent();
        $this->assertSame(0, $reader->appNotifications()->whereNull('read_at')->count());
        $this->assertNull($foreign->fresh()->read_at);

        // cancelling an order removes only its own new_order notifications
        $request = ['address' => 'Campus', 'payment_method' => 'cash', 'items' => [['book_id' => $book->id, 'return_date' => today()->addDays(5)->toDateString()]]];
        $kept = $this->postJson('/api/orders', $request)->assertCreated()->json('id');
        $cancelled = $this->postJson('/api/orders', $request)->assertCreated()->json('id');
        $orderIds = fn (User $owner) => $owner->appNotifications()->orderBy('id')->get()->pluck('data.order_id')->all();
        $this->assertSame([$order['id'], $kept, $cancelled], $orderIds($owners[0]));
        $this->deleteJson("/api/orders/$cancelled")->assertNoContent();
        foreach ($owners as $owner) {
            $this->assertSame([$order['id'], $kept], $orderIds($owner));
        }
        $this->assertSame(7, $reader->appNotifications()->count());
    }

    private function patchAsOwner(User $owner, string $path, array $data): void
    {
        $this->travel(1)->minutes();
        Sanctum::actingAs($owner);
        $this->patchJson($path, $data)->assertOk();
    }

    private function remindTwice(User $reader, int $expected): void
    {
        $this->artisan('library:remind')->assertSuccessful();
        $this->artisan('library:remind')->assertSuccessful();
        $this->assertSame($expected, $reader->appNotifications()->where('type', 'due')->count());
    }

    /** The user's newest notification, in both languages. */
    private function assertNotification(User $user, string $type, string $title, string $body, string $titleAr, string $bodyAr): void
    {
        Sanctum::actingAs($user);
        foreach (['en' => [$title, $body], 'ar' => [$titleAr, $bodyAr]] as $locale => [$expectedTitle, $expectedBody]) {
            $first = $this->getJson('/api/notifications', ['Accept-Language' => $locale])->assertOk()->json('0');
            $this->assertSame(['id', 'title', 'body', 'type', 'read', 'created_at'], array_keys($first));
            $this->assertSame([$type, $expectedTitle, $expectedBody, false], [$first['type'], $first['title'], $first['body'], $first['read']]);
            $this->assertSame(now()->toIso8601String(), $first['created_at']);
        }
    }
}
