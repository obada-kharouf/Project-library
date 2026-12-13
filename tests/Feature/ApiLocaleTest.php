<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiLocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_selects_the_requested_language_without_changing_status_codes(): void
    {
        $ar = ['Accept-Language' => 'ar-SY, en;q=0.8'];
        $credentials = ['phone' => '123', 'password' => 'reader-demo'];
        $this->postJson('/api/v1/auth/login', $credentials, $ar)
            ->assertUnprocessable()->assertJsonPath('errors.phone.0', 'صيغة رقم الموبايل غير صحيحة.');
        $this->postJson('/api/v1/auth/login', $credentials, ['Accept-Language' => 'en'])
            ->assertUnprocessable()->assertJsonPath('errors.phone.0', 'The phone field format is invalid.');
        $this->getJson('/api/v1/me', $ar)->assertUnauthorized()->assertJsonPath('message', 'يرجى تسجيل الدخول أولاً.');
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/books', [], $ar)->assertForbidden()
            ->assertJsonPath('message', 'ليس لديك صلاحية تنفيذ هذه العملية.');
        $this->postJson('/api/v1/orders', ['payment_method' => 'transfer'], $ar)
            ->assertUnprocessable()->assertJsonPath('errors.payment_reference.0', 'حقل مرجع التحويل مطلوب عند اختيار التحويل.');
    }
}
