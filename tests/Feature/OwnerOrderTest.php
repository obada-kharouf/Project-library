<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OwnerOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_ships_receives_and_records_returns(): void
    {
        $category = Category::create(['key' => 'science', 'ar' => 'علوم', 'en' => 'Science']);
        $details = ['author' => 'Noor', 'price' => 5000, 'stock' => 2, 'desc_ar' => 'Example'];
        $light = $category->books()->create(['title' => 'Light'] + $details);
        $sound = $category->books()->create(['title' => 'Sound'] + $details);
        $reader = User::factory()->create();

        Sanctum::actingAs($reader);
        $order = $this->postJson('/api/orders', [
            'address' => 'Damascus, Mazzeh',
            'payment_method' => 'cash',
            'items' => [
                ['book_id' => $light->id, 'return_date' => today()->addDays(10)->toDateString()],
                ['book_id' => $sound->id, 'return_date' => today()->addDays(3)->toDateString()],
            ],
        ])->assertCreated()->json();
        $path = '/api/owner/orders/'.$order['id'];
        $line = $path.'/items/'.$order['items'][0]['id'];

        $this->getJson('/api/owner/orders')->assertForbidden();
        $this->patchJson($path.'/status', ['status' => 'shipped'])->assertForbidden();
        $this->patchJson($path.'/payment', ['payment_status' => 'paid'])->assertForbidden();
        $this->deleteJson($line)->assertForbidden();
        $this->postJson($line.'/return')->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => UserRole::Owner]));
        $this->getJson('/api/owner/orders?status=preparing')->assertOk()->assertJsonCount(1)
            ->assertJsonPath('0.user_name', $reader->name)->assertJsonPath('0.user_phone', $reader->phone)
            ->assertJsonPath('0.payment_proof_url', null)->assertJsonCount(2, '0.items');

        $ship = fn () => $this->patchJson($path.'/status', ['status' => 'shipped']);
        $sound->update(['stock' => 0]);
        $ship()->assertConflict()->assertJsonPath('message', '"Sound" is out of stock.');
        $this->assertSame(2, $light->fresh()->stock);
        $sound->update(['stock' => 2]);

        $this->travel(3)->days();
        $ship()->assertConflict();
        $this->assertSame(2, $light->fresh()->stock);
        $this->assertSame(2, $sound->fresh()->stock);
        $this->travelBack();

        $ship()->assertOk()->assertJsonPath('status', 'shipped');
        $ship()->assertUnprocessable();
        $this->assertSame(1, $light->fresh()->stock);
        $this->assertSame(1, $sound->fresh()->stock);

        $received = $this->patchJson($path.'/status', ['status' => 'received'])->assertOk()->json('received_at');
        $this->assertNotNull($received);

        $this->postJson($line.'/return')->assertOk();
        $this->postJson($line.'/return')->assertOk();
        $this->assertSame(2, $light->fresh()->stock);
    }
}
