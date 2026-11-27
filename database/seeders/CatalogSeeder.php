<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Combo;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Carga el catálogo de ejemplo desde database/data/catalogo.json.
 * Edita ese archivo (o usa un panel de administración) para cambiar productos y precios.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('data/catalogo.json')), true);

        $categories = [];
        foreach ($data['categories'] as $i => $c) {
            $categories[$c['slug']] = Category::updateOrCreate(
                ['slug' => $c['slug']],
                [...$c, 'sort_order' => $i]
            );
        }

        foreach ($data['products'] as $p) {
            $variants = $p['variants'];
            $category = $categories[$p['category']];
            unset($p['variants'], $p['category']);

            $product = Product::updateOrCreate(
                ['slug' => $p['slug']],
                [...$p, 'category_id' => $category->id]
            );

            foreach ($variants as $v) {
                $product->variants()->updateOrCreate(['size_ml' => $v['size_ml']], $v);
            }
        }

        foreach ($data['combos'] as $c) {
            Combo::updateOrCreate(['slug' => $c['slug']], [
                'name' => $c['name'],
                'description' => $c['description'],
                'decant_count' => $c['decant_count'],
                'size_ml' => $c['size_ml'],
                'price' => $c['price'],
                'badge' => $c['badge'] ?? null,
                'category_slugs' => $c['categories'],
            ]);
        }

        foreach ($data['coupons'] as $c) {
            Coupon::updateOrCreate(['code' => $c['code']], $c);
        }
    }
}
