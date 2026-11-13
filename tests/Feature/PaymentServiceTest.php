<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\ChatSession;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_local_payment_instructions_and_confirms_manually(): void
    {
        config([
            'payments.methods.pago_movil.bank' => 'Banco de Prueba',
            'payments.methods.pago_movil.phone' => '0412-0000000',
            'payments.methods.pago_movil.id_number' => 'V-12345678',
            'payments.methods.pago_movil.holder' => 'Orderno C.A.',
        ]);

        $category = MenuCategory::query()->create([
            'name' => 'Platos',
            'slug' => 'platos',
            'is_active' => true,
        ]);

        $item = MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'Pizza',
            'slug' => 'pizza',
            'price' => 8.00,
            'stock' => 10,
            'is_available' => true,
            'prep_minutes' => 10,
        ]);

        $session = ChatSession::query()->create([
            'context' => [],
            'last_activity_at' => now(),
        ]);

        $order = app(OrderService::class)->createFromChat($session, [
            'customer_name' => 'María',
            'customer_phone' => '0414-1112233',
            'fulfillment_type' => 'pickup',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
            'payment_method' => 'pago_movil',
        ]);

        $payment = $order->payments()->firstOrFail();
        $instructions = app(PaymentService::class)->instructionsText($payment);

        $this->assertStringContainsString('Pago Móvil', $instructions);
        $this->assertStringContainsString('Banco de Prueba', $instructions);
        $this->assertStringContainsString($order->order_number, $instructions);
        $this->assertStringContainsString('8,00', $instructions);
        $this->assertStringNotContainsString('api_key', $instructions);

        $confirmed = app(PaymentService::class)->confirm($payment, 'REF-987654');

        $this->assertSame(PaymentStatus::Confirmed, $confirmed->status);
        $this->assertSame('REF-987654', $confirmed->reference);
        $this->assertSame(OrderStatus::Confirmed, $confirmed->order->status);
        $this->assertNotNull($confirmed->order->confirmed_at);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => OrderStatus::Confirmed->value,
            'changed_by' => 'staff',
        ]);
    }
}
