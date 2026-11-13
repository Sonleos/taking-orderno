<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_track_an_order_with_number_and_phone(): void
    {
        $order = Order::factory()->create([
            'customer_phone' => '0412-1234567',
        ]);

        $order->items()->create([
            'item_name' => 'Hamburguesa',
            'unit_price' => 7.50,
            'quantity' => 1,
            'line_total' => 7.50,
        ]);

        $response = $this->post(route('orders.search'), [
            'order_number' => $order->order_number,
            'phone' => '04121234567',
        ]);

        $response->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Hamburguesa');
    }

    public function test_a_wrong_phone_does_not_reveal_the_order(): void
    {
        $order = Order::factory()->create([
            'customer_phone' => '0412-1234567',
        ]);

        $response = $this->from(route('orders.track'))->post(route('orders.search'), [
            'order_number' => $order->order_number,
            'phone' => '0414-9999999',
        ]);

        $response->assertRedirect(route('orders.track'))
            ->assertSessionHasErrors('order_number');

        $this->assertGuest();
    }
}
