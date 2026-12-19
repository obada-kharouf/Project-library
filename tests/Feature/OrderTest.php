<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_reader_places_cancels_and_uploads_a_payment_proof(): void
    {
        Storage::fake('public');
        $category = Category::create(['key' => 'science', 'ar' => 'علوم', 'en' => 'Science']);
        $details = ['author' => 'Noor', 'price' => 5000, 'desc_ar' => 'Example'];
        $available = $category->books()->create(['title' => 'Light', 'stock' => 1] + $details);
        $soldOut = $category->books()->create(['title' => 'Sound', 'stock' => 0] + $details);
        $order = fn (int $bookId) => [
            'address' => 'Damascus, Mazzeh',
            'payment_method' => 'transfer',
            'items' => [['book_id' => $bookId, 'return_date' => today()->addWeek()->toDateString()]],
        ];
        Sanctum::actingAs(User::factory()->create());

        $cancelled = $this->postJson('/api/orders', $order($available->id))->assertCreated()
            ->assertJsonPath('total', 5000)->assertJsonPath('status', 'preparing')->assertJsonPath('items.0.title', 'Light')->json('id');
        $this->postJson('/api/orders', $order($soldOut->id))->assertConflict()->assertJsonPath('message', '"Sound" is out of stock.');
        $this->deleteJson('/api/orders/'.$cancelled)->assertNoContent();
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);

        $id = $this->postJson('/api/orders', $order($available->id))->assertCreated()->json('id');
        $proof = fn () => ['proof' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf')];
        $this->post("/api/orders/$id/payment-proof", $proof(), ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('has_payment_proof', true)->assertJsonMissingPath('payment_proof_url');
        $this->assertCount(1, Storage::disk('public')->files('proofs'));
        $this->assertSame(1, $available->fresh()->stock);

        Sanctum::actingAs(User::factory()->create());
        $this->post("/api/orders/$id/payment-proof", $proof(), ['Accept' => 'application/json'])->assertForbidden();
    }
}
