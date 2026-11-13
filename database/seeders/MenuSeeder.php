<?php

namespace Database\Seeders;

use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menu = [
            'entradas' => [
                'name' => 'Entradas',
                'description' => 'Para abrir el apetito.',
                'sort_order' => 1,
                'items' => [
                    ['Tequeños de queso (6 uds)', 4.50, 30, 8, ['lácteos', 'gluten']],
                    ['Empanadas de carne (2 uds)', 3.20, 24, 7, ['gluten']],
                    ['Nachos con queso', 5.50, 18, 9, ['lácteos']],
                ],
            ],
            'platos-fuertes' => [
                'name' => 'Platos fuertes',
                'description' => 'Lo principal de la casa.',
                'sort_order' => 2,
                'items' => [
                    ['Hamburguesa clásica', 7.50, 20, 12, ['gluten', 'lácteos']],
                    ['Hamburguesa doble', 9.90, 15, 14, ['gluten', 'lácteos']],
                    ['Pollo crispy con papas', 8.20, 18, 13, ['gluten']],
                    ['Pabellón criollo', 9.50, 12, 15, []],
                    ['Pizza margarita personal', 8.00, 10, 14, ['gluten', 'lácteos']],
                ],
            ],
            'bebidas' => [
                'name' => 'Bebidas',
                'description' => 'Bien frías.',
                'sort_order' => 3,
                'items' => [
                    ['Refresco 350 ml', 1.80, 40, 2, []],
                    ['Jugo natural del día', 2.50, 20, 4, []],
                    ['Agua mineral 500 ml', 1.20, 50, 1, []],
                    ['Café expreso', 1.50, 30, 3, []],
                ],
            ],
            'postres' => [
                'name' => 'Postres',
                'description' => 'El final feliz.',
                'sort_order' => 4,
                'items' => [
                    ['Tres leches', 3.50, 12, 5, ['lácteos', 'huevo', 'gluten']],
                    ['Brownie con helado', 3.80, 10, 5, ['lácteos', 'huevo', 'gluten']],
                ],
            ],
        ];

        foreach ($menu as $slug => $categoryData) {
            $category = MenuCategory::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $categoryData['name'],
                    'description' => $categoryData['description'],
                    'sort_order' => $categoryData['sort_order'],
                    'is_active' => true,
                ],
            );

            foreach ($categoryData['items'] as [$name, $price, $stock, $prepMinutes, $allergens]) {
                MenuItem::query()->updateOrCreate(
                    ['slug' => Str::slug($name)],
                    [
                        'menu_category_id' => $category->id,
                        'name' => $name,
                        'description' => null,
                        'price' => $price,
                        'stock' => $stock,
                        'is_available' => true,
                        'allergens' => $allergens,
                        'prep_minutes' => $prepMinutes,
                    ],
                );
            }
        }
    }
}
