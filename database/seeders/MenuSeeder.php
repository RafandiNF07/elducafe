<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $menus = [
            ['name' => 'Nasi Goreng', 'price' => 15000, 'category' => Menu::CATEGORY_MAKANAN],
            ['name' => 'Es Teh', 'price' => 5000, 'category' => Menu::CATEGORY_MINUMAN],
            ['name' => 'Mie Goreng', 'price' => 17000, 'category' => Menu::CATEGORY_MAKANAN],
        ];

        foreach ($menus as $menu) {
            Menu::updateOrCreate(['name' => $menu['name']], $menu);
        }
    }
}
