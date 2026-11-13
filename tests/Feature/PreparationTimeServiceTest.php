<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\DeliveryZone;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\Orders\PreparationTimeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreparationTimeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_counts_active_orders_and_items_in_the_kitchen_queue(): void
    {
        $item = MenuItem::factory()->create(['prep_minutes' => 10]);

        $first = Order::factory()->create(['status' => OrderStatus::Confirmed]);
        $first->items()->create([
            'menu_item_id' => $item->id,
            'item_name' => $item->name,
            'unit_price' => 5,
            'quantity' => 2,
            'line_total' => 10,
        ]);

        $second = Order::factory()->create(['status' => OrderStatus::Preparing]);
        $second->items()->create([
            'menu_item_id' => $item->id,
            'item_name' => $item->name,
            'unit_price' => 5,
            'quantity' => 2,
            'line_total' => 10,
        ]);

        $pending = Order::factory()->create(['status' => OrderStatus::PendingPayment]);
        $pending->items()->create([
            'menu_item_id' => $item->id,
            'item_name' => $item->name,
            'unit_price' => 5,
            'quantity' => 10,
            'line_total' => 50,
        ]);

        $estimate = app(PreparationTimeService::class)->estimate();

        $this->assertSame(2, $estimate['queue_orders']);
        $this->assertSame(4, $estimate['queue_items']);
        // base 15 + (2 * 4) + (4 * 2) = 31, redondeado a 35.
        $this->assertSame(35, $estimate['min_minutes']);
        $this->assertSame(40, $estimate['max_minutes']);
    }

    public function test_it_adds_the_delivery_zone_buffer(): void
    {
        $zone = DeliveryZone::factory()->create(['estimated_minutes' => 20]);

        $estimate = app(PreparationTimeService::class)->estimate($zone);

        $this->assertSame(25, $estimate['delivery_extra_minutes']);
        $this->assertSame(40, $estimate['min_minutes']);
    }
}
