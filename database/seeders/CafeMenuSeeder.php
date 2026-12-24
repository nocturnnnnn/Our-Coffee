<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\ModifierGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CafeMenuSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->add('signature-coffee', 'Salted Caramel Mocha', 38000,
                'Espresso, cokelat Belgia, susu segar, dan karamel asin.',
                ['ING-COF-001' => 18, 'ING-COC-001' => 18, 'ING-DRY-001' => 150, 'ING-SYR-002' => 15, 'ING-PKG-001' => 1],
                ['Suhu', 'Tambahan']);

            $this->add('espresso-based', 'Espresso Macchiato', 24000,
                'Espresso panas dengan sedikit buih susu segar.',
                ['ING-COF-001' => 18, 'ING-DRY-001' => 25, 'ING-PKG-001' => 1]);

            $this->add('non-coffee', 'Vanilla Oat Matcha', 39000,
                'Matcha Uji dengan susu oat dan sirup vanila.',
                ['ING-TEA-001' => 4, 'ING-DRY-002' => 180, 'ING-SYR-003' => 15, 'ING-PKG-001' => 1],
                ['Suhu']);

            $this->add('pastry-bites', 'Croissant Cokelat', 30000,
                'Butter croissant renyah dengan saus cokelat Belgia dan susu segar.',
                ['ING-BKR-001' => 1, 'ING-COC-001' => 12, 'ING-DRY-001' => 10]);
        });
    }

    /**
     * @param  array<string,int>  $recipe
     * @param  list<string>  $groups
     */
    private function add(string $category, string $name, int $price, string $description, array $recipe, array $groups = []): void
    {
        $slug = Str::slug($name);
        if (MenuItem::withTrashed()->where('slug', $slug)->orWhere('name', $name)->exists()) {
            return;
        }

        $categoryId = Category::query()->where('slug', $category)->firstOrFail()->id;
        $menu = MenuItem::query()->create([
            'category_id' => $categoryId,
            'name' => $name,
            'slug' => $slug,
            'price' => $price,
            'description' => $description,
            'sort_order' => 1 + (int) MenuItem::query()->where('category_id', $categoryId)->max('sort_order'),
            'is_active' => true,
            'is_available' => true,
        ]);

        foreach ($recipe as $sku => $quantity) {
            $menu->ingredients()->attach(Ingredient::query()->where('sku', $sku)->firstOrFail()->id, ['quantity' => $quantity]);
        }

        foreach ($groups as $index => $group) {
            $menu->modifierGroups()->attach(ModifierGroup::query()->where('name', $group)->firstOrFail()->id, ['sort_order' => $index + 1]);
        }
    }
}
