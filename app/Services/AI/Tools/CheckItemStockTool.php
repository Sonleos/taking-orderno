<?php

namespace App\Services\AI\Tools;

use App\Models\ChatSession;
use App\Models\MenuItem;

class CheckItemStockTool extends AbstractChatTool
{
    public function name(): string
    {
        return 'check_item_stock';
    }

    public function description(): string
    {
        return 'Verifica si un producto específico tiene stock suficiente para la cantidad solicitada.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'item_id' => [
                    'type' => 'integer',
                    'description' => 'ID del producto obtenido de get_menu.',
                ],
                'quantity' => [
                    'type' => 'integer',
                    'description' => 'Cantidad deseada por el cliente.',
                    'minimum' => 1,
                    'maximum' => 50,
                ],
            ],
            'required' => ['item_id', 'quantity'],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $arguments, ChatSession $session): array
    {
        $data = $this->validate($arguments, [
            'item_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $item = MenuItem::query()->with('category')->find($data['item_id']);

        if ($item === null) {
            return [
                'found' => false,
                'available' => false,
                'message' => 'Ese producto no existe en el menú actual.',
            ];
        }

        $quantity = (int) $data['quantity'];

        return [
            'found' => true,
            'item_id' => $item->id,
            'name' => $item->name,
            'category' => $item->category?->name,
            'price' => (float) $item->price,
            'requested_quantity' => $quantity,
            'stock' => $item->stock,
            'available' => $item->isAvailableFor($quantity),
            'max_quantity' => min($item->stock, 20),
            'message' => $item->isAvailableFor($quantity)
                ? 'Hay stock suficiente.'
                : "Solo hay {$item->stock} unidades disponibles.",
        ];
    }
}
