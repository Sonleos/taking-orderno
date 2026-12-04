<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_logs_the_creation_of_a_menu_item_with_the_authenticated_user(): void
    {
        $user = User::factory()->create();
        $category = MenuCategory::factory()->create(['name' => 'Bebidas']);

        $this->actingAs($user);

        $item = MenuItem::factory()->create([
            'menu_category_id' => $category->id,
            'name' => 'Café expreso',
        ]);

        $log = ActivityLog::query()
            ->where('model_type', MenuItem::class)
            ->where('model_id', $item->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(ActivityAction::Created, $log->action);
        $this->assertSame($user->id, $log->user_id);
        $this->assertStringContainsString('Café expreso', $log->description);
        $this->assertStringContainsString('creado', $log->description);
    }

    public function test_it_logs_updates_with_the_changed_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $item = MenuItem::factory()->create(['name' => 'Pizza margarita']);

        $item->update([
            'price' => 9.99,
            'stock' => 4,
        ]);

        $log = ActivityLog::query()
            ->where('model_type', MenuItem::class)
            ->where('model_id', $item->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(ActivityAction::Updated, $log->action);
        $this->assertStringContainsString('Pizza margarita', $log->description);
        $this->assertStringContainsString('precio', $log->description);
        $this->assertStringContainsString('stock', $log->description);
    }

    public function test_it_ignores_updates_that_only_touch_the_timestamp(): void
    {
        $item = MenuItem::factory()->create(['name' => 'Agua mineral']);

        $countBefore = ActivityLog::query()
            ->where('model_type', MenuItem::class)
            ->where('model_id', $item->id)
            ->count();

        $item->touch();

        $countAfter = ActivityLog::query()
            ->where('model_type', MenuItem::class)
            ->where('model_id', $item->id)
            ->count();

        $this->assertSame($countBefore, $countAfter);
    }

    public function test_it_logs_the_deletion_of_a_menu_item(): void
    {
        $item = MenuItem::factory()->create(['name' => 'Brownie']);

        $item->delete();

        $log = ActivityLog::query()
            ->where('model_type', MenuItem::class)
            ->where('model_id', $item->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(ActivityAction::Deleted, $log->action);
        $this->assertStringContainsString('Brownie', $log->description);
        $this->assertStringContainsString('eliminado', $log->description);
    }

    public function test_it_logs_order_creation_and_status_changes_in_spanish(): void
    {
        $order = Order::factory()->create([
            'order_number' => 'ORD-20261204-TEST01',
            'status' => OrderStatus::PendingPayment,
            'customer_name' => 'María Pérez',
            'total' => 12.50,
        ]);

        $createdLog = ActivityLog::query()
            ->where('model_type', Order::class)
            ->where('model_id', $order->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(ActivityAction::Created, $createdLog->action);
        $this->assertStringContainsString('ORD-20261204-TEST01', $createdLog->description);
        $this->assertStringContainsString('12,50', $createdLog->description);

        $order->update(['status' => OrderStatus::Confirmed]);

        $updatedLog = ActivityLog::query()
            ->where('model_type', Order::class)
            ->where('model_id', $order->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(ActivityAction::Updated, $updatedLog->action);
        $this->assertStringContainsString('Pendiente de pago', $updatedLog->description);
        $this->assertStringContainsString('Confirmado', $updatedLog->description);
    }

    public function test_guests_cannot_access_the_activity_log(): void
    {
        $this->get(route('activity.index'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_staff_can_view_summary_and_filter_the_activity_log(): void
    {
        $user = User::factory()->create();

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'action' => ActivityAction::Created->value,
            'model_type' => MenuItem::class,
            'model_id' => 1,
            'description' => 'Producto «Tequeños» creado.',
        ]);

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'action' => ActivityAction::Deleted->value,
            'model_type' => MenuItem::class,
            'model_id' => 2,
            'description' => 'Producto «Empanadas» eliminado.',
        ]);

        $response = $this->actingAs($user)->get(route('activity.index'));

        $response->assertOk()
            ->assertSee('Bitácora de actividad')
            ->assertSee('Producto «Tequeños» creado.')
            ->assertSee('Producto «Empanadas» eliminado.')
            ->assertViewHas('stats', fn (array $stats): bool => $stats['total'] === 2
                && $stats['created'] === 1
                && $stats['updated'] === 0
                && $stats['deleted'] === 1);

        $filtered = $this->actingAs($user)->get(route('activity.index', ['action' => 'eliminado']));

        $filtered->assertOk()
            ->assertSee('Producto «Empanadas» eliminado.')
            ->assertDontSee('Producto «Tequeños» creado.')
            ->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1);
    }

    public function test_an_invalid_action_filter_is_ignored(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('activity.index', ['action' => 'inventado']))
            ->assertOk()
            ->assertViewHas('action', null);
    }

    public function test_the_activity_log_is_paginated(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 16) as $index) {
            ActivityLog::query()->create([
                'user_id' => $user->id,
                'action' => ActivityAction::Created->value,
                'model_type' => MenuItem::class,
                'model_id' => $index,
                'description' => 'Producto «Producto '.$index.'» creado.',
            ]);
        }

        $response = $this->actingAs($user)->get(route('activity.index'));

        $response->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->count() === 15 && $logs->total() === 16);
    }
}
