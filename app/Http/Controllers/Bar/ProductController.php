<?php

namespace App\Http\Controllers\Bar;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::query()->with('includes')->ordered()->get();

        return view('bar.products', [
            'groups' => [
                'Listino' => $products->where('kind', Product::KIND_ITEM),
                'Menù e offerte' => $products->where('kind', Product::KIND_MENU),
                'Bibite' => $products->where('kind', Product::KIND_DRINK),
            ],
            'items' => $products->where('kind', Product::KIND_ITEM),
            'categories' => $products->pluck('category')->filter()->unique()->sort()->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $product = Product::create($this->validated($request));
        $this->handleImage($request, $product);
        $this->syncFeatured($product);

        return back()->with('status', "«{$product->name}» aggiunto al listino.");
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));
        $this->handleImage($request, $product);
        $this->syncFeatured($product);

        return back()->with('status', "«{$product->name}» aggiornato.");
    }

    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['is_available' => ! $product->is_available]);

        return back()->with('status', $product->is_available
            ? "«{$product->name}» di nuovo disponibile."
            : "«{$product->name}» segnato come esaurito.");
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in([Product::KIND_ITEM, Product::KIND_MENU, Product::KIND_DRINK])],
            'name' => ['required', 'string', 'max:60'],
            'label' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:140'],
            'ingredients' => ['nullable', 'string', 'max:300'],
            'price' => ['required', 'regex:/^\d{1,3}([.,]\d{1,2})?$/'],
            'badge' => ['nullable', 'string', 'max:30'],
            'badge_tone' => ['nullable', Rule::in(['lime', 'light', 'brand'])],
            'gift' => ['nullable', 'string', 'max:30'],
            'includes_product_id' => ['nullable', 'integer', 'exists:products,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'image', 'max:4096'],
        ], [
            'price.regex' => 'Scrivi il prezzo come 3,50.',
        ]);

        $data['price_cents'] = (int) round(((float) str_replace(',', '.', $data['price'])) * 100);
        $data['is_hot'] = $request->boolean('is_hot');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['is_available'] = $request->boolean('is_available', $product?->is_available ?? true);
        $data['sort_order'] ??= 0;
        unset($data['price'], $data['image']);

        return $data;
    }

    private function handleImage(Request $request, Product $product): void
    {
        if ($request->boolean('remove_image') && $product->image_path) {
            Storage::disk('public')->delete($product->image_path);
            $product->update(['image_path' => null]);
        }

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $product->update(['image_path' => $request->file('image')->store('products', 'public')]);
        }
    }

    /** Una sola offerta del giorno alla volta. */
    private function syncFeatured(Product $product): void
    {
        if ($product->is_featured) {
            Product::query()->whereKeyNot($product->id)->update(['is_featured' => false]);
        }
    }
}
