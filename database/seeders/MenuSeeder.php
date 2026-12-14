<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Seed the menu list taken from the cafe's menu photos.
     */
    public function run(): void
    {
        $menus = [
            Menu::KATEGORI_MAKANAN => [
                'Ayam Penyet' => 15000,
                'Ayam Bakar' => 15000,
                'Lele Goreng' => 18000,
                'Nila Goreng' => 18000,
                'Cah Kangkung' => 10000,
                'Tumis Bayam' => 10000,
                'Nasi Goreng Biasa' => 10000,
                'Nasi Goreng Ayam' => 15000,
                'Nasi Goreng Telur' => 12000,
                'Nasi Goreng Bakso' => 15000,
                'Nasi Goreng Komplit' => 25000,
                'Mie Ayam' => 12000,
                'Mie Ayam Bakso Biasa' => 15000,
                'Mie Ayam Bakso Urat' => 17000,
                'Mie Ayam Bakso Telur' => 17000,
                'Mie Ayam Bakso Komplit' => 22000,
                'Miso Ayam' => 12000,
                'Miso Ceker' => 12000,
                'Bakso Kosong' => 12000,
                'Bakso' => 12000,
                'Bakso Urat' => 15000,
                'Bakso Telur' => 17000,
                'Bakso Komplit' => 22000,
            ],
            Menu::KATEGORI_MINUMAN => [
                'Kopi Gula Aren' => 18000,
                'Butterscotch' => 18000,
                'Macchiato' => 18000,
                'Cappuccino' => 18000,
                'Americano' => 18000,
                'Espresso' => 15000,
                'Kopi Latte' => 18000,
                'Es Susu Coklat' => 18000,
                'Green Tea/Matcha' => 12000,
                'Chocolatos' => 12000,
                'Beng Beng' => 12000,
                'Lemon Tea' => 12000,
                'Es Jeruk Peras' => 10000,
                'Es Melon Selasih' => 5000,
                'Black Currant' => 12000,
                'Cocacola' => 8000,
                'Cocacola Flout' => 12000,
                'Fanta Float' => 12000,
                'Fanta Susu' => 12000,
                'Sprite Lemon Squash' => 12000,
                'Milo Dingin' => 10000,
                'Es Kosong' => 2000,
                'Teh Tarik' => 12000,
                'Ice Cream' => 12000,
                'Banana Split' => 12000,
                'Juice Jeruk' => 10000,
                'Juice Semangka' => 12000,
                'Juice Sunkist' => 12000,
                'Juice Terong Belanda' => 12000,
                'Juice Naga' => 12000,
                'Juice Timun' => 12000,
                'Juice Alpukat' => 12000,
                'Juice Apel Merah' => 12000,
                'Juice Apel Hijau' => 12000,
                'Juice Wortel' => 12000,
                'Juice Tomat' => 12000,
                'Juice Mangga' => 12000,
                'Juice Jagung' => 12000,
                'Juice Sirsak' => 12000,
                'Juice Nanas' => 12000,
            ],
        ];

        foreach ($menus as $category => $items) {
            foreach ($items as $name => $price) {
                $existing = Menu::withTrashed()->firstOrNew(['nama' => $name]);

                $existing->fill([
                    'nama' => $name,
                    'harga' => $price,
                    'kategori' => $category,
                ]);

                if ($existing->trashed()) {
                    $existing->deletedAt = null;
                }

                $existing->save();
            }
        }
    }
}
