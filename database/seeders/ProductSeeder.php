<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['Piadina cotto', 'Piadina cotto', 'Piadine', 'Cotto e formaggio', 350, 'Fusotti in omaggio', 'lime', 'fusotti', true],
            ['Caliente', 'Focaccia Caliente', 'Focacce', 'Provola affumicata e salame piccante', 350, 'Nuovo', 'light', null, true],
            ['Fumè', 'Focaccia Fumè', 'Focacce', 'Provola filante, pancetta e funghi', 350, 'Nuovo', 'light', null, true],
            ['Cotoletta', 'Cotoletta', 'Ghiotti', 'Pollo croccante ed Edamer', 350, null, null, null, true],
            ['Italiana', 'Focaccia Italiana', 'Focacce', 'Rucola, mozzarella e stracchino', 350, null, null, null, false],
            ['Hot Dog', 'Hot Dog', 'Panini', 'Würstel di pollo e tacchino', 250, null, null, null, true],
            ['Margherita', 'Pizzetta Margherita', 'Pizzette', 'Calda, profumata, ricca di sapore', 200, 'La più amata', 'brand', null, true],
            ['Rustico Piccante', 'Rustico Piccante', 'Rustici', 'Salume piccante e formaggio cremoso', 350, null, null, null, true],
            ['Alpino', 'Panino Alpino', 'Sfiziosi', 'Speck, Edamer e funghi trifolati', 350, null, null, null, true],
            ['Campagnolo', 'Campagnolo', 'Ghiotti', 'Porchetta e funghi nel pane al rosmarino', 350, null, null, null, true],
        ];

        // Dalle schede del bar.
        $ingredients = [
            'Piadina cotto' => 'Piadina, prosciutto cotto, formaggio Edamer',
            'Caliente' => 'Focaccia, provola affumicata, salame piccante',
            'Fumè' => 'Focaccia, provola filante, pancetta croccante, funghi champignons',
            'Cotoletta' => 'Cotoletta di pollo, formaggio Edamer, pane morbido',
            'Italiana' => 'Focaccia, rucola, mozzarella, stracchino',
            'Hot Dog' => 'Würstel di pollo e tacchino, pane da hot dog',
            'Margherita' => 'Pomodoro, mozzarella',
            'Rustico Piccante' => 'Salume piccante, formaggio cremoso',
            'Alpino' => 'Speck, formaggio Edamer, funghi trifolati',
            'Campagnolo' => 'Pane al rosmarino, porchetta, formaggio Edamer, funghi trifolati, maionese',
        ];

        $byName = [];
        foreach ($items as $i => [$name, $label, $category, $description, $price, $badge, $tone, $gift, $hot]) {
            $byName[$name] = Product::updateOrCreate(['kind' => Product::KIND_ITEM, 'name' => $name], [
                'label' => $label,
                'category' => $category,
                'description' => $description,
                'ingredients' => $ingredients[$name] ?? null,
                'price_cents' => $price,
                'badge' => $badge,
                'badge_tone' => $tone,
                'gift' => $gift,
                'is_hot' => $hot,
                'sort_order' => $i + 1,
            ]);
        }

        $menu = Product::updateOrCreate(['kind' => Product::KIND_MENU, 'name' => 'Menù Piadina e Bibita'], [
            'label' => 'Menù Piadina e Bibita',
            'category' => 'Menù',
            'description' => 'Piadina cotto ed Edamer + bibita a scelta',
            'ingredients' => 'Piadina, prosciutto cotto, formaggio Edamer, bibita a scelta',
            'price_cents' => 500,
            'is_hot' => true,
            'is_featured' => true,
            'includes_product_id' => $byName['Piadina cotto']->id,
            'sort_order' => 1,
        ]);

        $images = [
            'piadina-cotto' => $byName['Piadina cotto'],
            'caliente' => $byName['Caliente'],
            'fume' => $byName['Fumè'],
            'cotoletta' => $byName['Cotoletta'],
            'italiana' => $byName['Italiana'],
            'hot-dog' => $byName['Hot Dog'],
            'margherita' => $byName['Margherita'],
            'rustico-piccante' => $byName['Rustico Piccante'],
            'alpino' => $byName['Alpino'],
            'campagnolo' => $byName['Campagnolo'],
            'menu-piadina-bibita' => $menu,
        ];
        foreach ($images as $file => $product) {
            $this->attachImage($product, $file);
        }

        $drinks = [
            'Coca-Cola' => 'coca-cola',
            'Fanta' => 'fanta',
            'Sprite' => 'sprite',
            'Estathé pesca' => 'estathe-pesca',
            'Acqua naturale' => 'acqua-naturale',
            'Acqua frizzante' => 'acqua-frizzante',
        ];
        foreach (array_keys($drinks) as $i => $drink) {
            $byName[$drink] = Product::updateOrCreate(['kind' => Product::KIND_DRINK, 'name' => $drink], [
                'label' => $drink,
                'category' => 'Bibite',
                'price_cents' => 150,
                'is_hot' => false,
                'sort_order' => $i + 1,
            ]);
            $this->attachImage($byName[$drink], $drinks[$drink]);
        }
    }

    /** Copia la foto di prova in storage/app/public/products, se il prodotto non ne ha già una. */
    private function attachImage(Product $product, string $file): void
    {
        $source = database_path("seeders/images/{$file}.jpg");
        if ($product->image_path || ! is_file($source)) {
            return;
        }

        $path = "products/{$file}.jpg";
        Storage::disk('public')->put($path, file_get_contents($source));
        $product->update(['image_path' => $path]);
    }
}
