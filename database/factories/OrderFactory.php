<?php

namespace Database\Factories;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => 'ORD-TEST-'.fake()->unique()->numerify('######'),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('0412#######'),
            'fulfillment_type' => FulfillmentType::Pickup,
            'status' => OrderStatus::Confirmed,
            'subtotal' => 10.00,
            'delivery_fee' => 0,
            'total' => 10.00,
            'confirmed_at' => now(),
        ];
    }
}
