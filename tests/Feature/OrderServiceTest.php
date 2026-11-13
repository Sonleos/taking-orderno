<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ChatSession;
use App\Models\DeliveryZone;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private MenuItem $burger;

    private DeliveryZone $zone;

    private ChatSession $chatSession;

    protected function setUp(): void
    {
        parent::setUp();

        $category = MenuCategory::query()->create([
            'name' => 'Platos',
            'slug' => 'platos',
            'is_active' => true,
        ]);

        $this->burger = MenuItem::query()->create([
            'menu_category_id' => $category->id,
            'name' => 'Hamburguesa',
            'slug' => 'hamburguesa',
            'price' => 7.50,
            'stock' => 5,
            'is_available' => true,
            'prep_minutes' => 10,
        ]);

        $this->zone = DeliveryZone::query()->create([
            'name' => 'Centro',
            'fee' => 2.00,
            'estimated_minutes' => 15,
            'is_active' => true,
        ]);

        $this->chatSession = ChatSession::query()->create([
            'context' => [],
            'last_activity_at' => now(),
        ]);
    }

    public function test_it_creates_a_delivery_order_with_server_side_prices_and_reserves_stock(): void
    {
        $order = app(OrderService::class)->createFromChat($this->chatSession, [
            'customer_name' => 'Ana Pérez',
            'customer_phone' => '0412-1234567',
            'fulfillment_type' => 'delivery',
            'delivery_zone_id' => $this->zone->id,
            'delivery_address' => 'Av. Principal, casa 12',
            'items' => [
                ['menu_item_id' => $this->burger->id, 'quantity' => 2],
            ],
            'payment_method' => 'pago_movil',
        ]);

        $this->assertSame(15.00, (float) $order->subtotal);
        $this->assertSame(2.00, (float) $order->delivery_fee);
        $this->assertSame(17.00, (float) $order->total);
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(3, $this->burger->fresh()->stock);

        $payment = $order->payments()->firstOrFail();
        $this->assertSame(PaymentMethod::PagoMovil, $payment->method);
        $this->assertSame(PaymentStatus::AwaitingConfirmation, $payment->status);
        $this->assertNotNull($order->estimated_ready_at);

        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => OrderStatus::PendingPayment->value,
        ]);
    }

    public function test_it_marks_cash_orders_as_confirmed(): void
    {
        $order = app(OrderService::class)->createFromChat($this->chatSession, [
            'customer_name' => 'Luis',
            'customer_phone' => '0414-0000000',
            'fulfillment_type' => 'pickup',
            'items' => [['menu_item_id' => $this->burger->id, 'quantity' => 1]],
            'payment_method' => 'efectivo',
        ]);

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payments()->firstOrFail()->status);
        $this->assertNotNull($order->confirmed_at);
    }

    public function test_it_rejects_orders_when_stock_is_insufficient(): void
    {
        try {
            app(OrderService::class)->createFromChat($this->chatSession, [
                'customer_name' => 'Luis',
                'customer_phone' => '0414-0000000',
                'fulfillment_type' => 'pickup',
                'items' => [['menu_item_id' => $this->burger->id, 'quantity' => 6]],
                'payment_method' => 'efectivo',
            ]);
            $this->fail('Se esperaba una BusinessRuleException.');
        } catch (BusinessRuleException $exception) {
            $this->assertStringContainsString('Solo quedan 5', $exception->getMessage());
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(5, $this->burger->fresh()->stock);
    }

    public function test_it_is_idempotent_for_recent_duplicate_tool_calls(): void
    {
        $payload = [
            'customer_name' => 'Ana',
            'customer_phone' => '0412-1234567',
            'fulfillment_type' => 'pickup',
            'items' => [['menu_item_id' => $this->burger->id, 'quantity' => 1]],
            'payment_method' => 'efectivo',
        ];

        $first = app(OrderService::class)->createFromChat($this->chatSession, $payload);
        $second = app(OrderService::class)->createFromChat($this->chatSession, $payload);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(4, $this->burger->fresh()->stock);
    }

    public function test_it_rejects_delivery_without_an_active_zone(): void
    {
        $this->expectException(BusinessRuleException::class);

        app(OrderService::class)->createFromChat($this->chatSession, [
            'customer_name' => 'Ana',
            'customer_phone' => '0412-1234567',
            'fulfillment_type' => 'delivery',
            'delivery_zone_id' => 9999,
            'delivery_address' => 'Calle falsa',
            'items' => [['menu_item_id' => $this->burger->id, 'quantity' => 1]],
            'payment_method' => 'efectivo',
        ]);
    }
}
