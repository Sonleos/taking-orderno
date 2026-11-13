<?php

namespace App\Services\AI\Tools;

use App\Models\ChatSession;
use App\Services\Menu\MenuService;

class GetMenuTool extends AbstractChatTool
{
    public function __construct(private readonly MenuService $menu) {}

    public function name(): string
    {
        return 'get_menu';
    }

    public function description(): string
    {
        return 'Devuelve el menú activo con precios y stock real en tiempo real. '
            .'Úsalo siempre antes de recomendar o confirmar productos.';
    }

    public function parameters(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'category' => [
                    'type' => 'string',
                    'description' => 'Filtro opcional por nombre de categoría (por ejemplo "bebidas").',
                ],
            ],
            'required' => [],
            'additionalProperties' => false,
        ];
    }

    public function handle(array $arguments, ChatSession $session): array
    {
        $data = $this->validate($arguments, [
            'category' => ['nullable', 'string', 'max:60'],
        ]);

        return $this->menu->toolPayload($data['category'] ?? null);
    }
}
