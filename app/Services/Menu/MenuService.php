<?php

namespace App\Services\Menu;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MenuService
{
    /**
     * @return Collection<int, MenuCategory>
     */
    public function categories(): Collection
    {
        return MenuCategory::query()
            ->active()
            ->ordered()
            ->with(['items' => fn ($query) => $query->available()->orderBy('name')])
            ->get();
    }

    public function findAvailableItem(int $id): ?MenuItem
    {
        return MenuItem::query()->available()->with('category')->find($id);
    }

    /**
     * Payload compacto para el modelo: solo datos necesarios y stock real.
     *
     * @return array<string, mixed>
     */
    public function toolPayload(?string $categoryFilter = null): array
    {
        $categories = $this->categories();

        if ($categoryFilter !== null && $categoryFilter !== '') {
            $needle = Str::lower(Str::slug($categoryFilter, ' '));

            $categories = $categories->filter(function (MenuCategory $category) use ($needle): bool {
                return Str::lower(Str::slug($category->name, ' ')) === $needle
                    || Str::contains(Str::lower($category->name), $needle);
            })->values();
        }

        return [
            'currency' => config('payments.currency', 'USD'),
            'categories' => $categories->map(fn (MenuCategory $category): array => [
                'name' => $category->name,
                'description' => $category->description,
                'items' => $category->items->map(fn (MenuItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'price' => (float) $item->price,
                    'stock' => $item->stock,
                    'max_quantity' => min($item->stock, 20),
                    'prep_minutes' => $item->prep_minutes,
                    'allergens' => $item->allergens ?? [],
                ])->values()->all(),
            ])->values()->all(),
            'note' => 'El stock mostrado es en tiempo real. Verifica antes de confirmar.',
        ];
    }
}
