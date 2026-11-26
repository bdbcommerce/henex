<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('pages.products.index');
    }

    public function category(string $slug): View
    {
        $category = Category::findBySlugOrRedirect($slug);   // old slugs 301 to the current URL
        abort_unless($category->is_active, 404);

        return view('pages.products.index', compact('category'));
    }

    public function show(Product $product): View
    {
        abort_if(! $product->is_active, 404);

        $product->load(['categories', 'media', 'attributeValues.attribute']);

        $specs = $this->specRows($product);

        $relatedProducts = Product::where('is_active', true)
            ->whereHas('categories', fn ($q) =>
                $q->whereIn('categories.id', $product->categories->pluck('id'))
            )
            ->where('id', '!=', $product->id)
            ->with(['media', 'attributeValues.attribute'])
            ->orderBy('sort_order')
            ->limit(4)
            ->get();

        return view('pages.products.show', compact('product', 'relatedProducts', 'specs'));
    }

    /** Side-by-side spec comparison: /compare?ids=1,2,3 (up to 4 models). */
    public function compare(Request $request): View
    {
        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->take(4)
            ->values();

        $products = Product::where('is_active', true)
            ->with(['media', 'attributeValues.attribute'])
            ->findMany($ids)
            ->sortBy(fn ($p) => $ids->search($p->id))   // keep the order the visitor picked
            ->values();

        $specs = $products->mapWithKeys(fn ($p) => [$p->id => $this->specRows($p)->keyBy('id')]);

        // Row order = attribute sort order, across every attribute any selected product has.
        $rows = $specs->flatMap(fn ($rows) => $rows->values())
            ->unique('id')
            ->sortBy('sort')
            ->values()
            ->map(function ($row) use ($products, $specs) {
                $values = $products->map(fn ($p) => $specs[$p->id][$row['id']]['value'] ?? null);

                return [
                    'key'    => $row['key'],
                    'values' => $values,
                    'same'   => $values->unique()->count() === 1,
                ];
            });

        return view('pages.products.compare', compact('products', 'rows'));
    }

    /** Spec table rows from attributes: "Connectivity" → "USB cable, Bluetooth". */
    private function specRows(Product $product): Collection
    {
        $locale = app()->getLocale();

        return $product->attributeValues
            ->filter(fn ($v) => $v->attribute?->is_active)
            ->sortBy([fn ($a, $b) => $a->attribute->sort_order <=> $b->attribute->sort_order, fn ($a, $b) => $a->sort_order <=> $b->sort_order])
            ->groupBy('attribute_id')
            ->map(fn ($values) => [
                'id'    => $values->first()->attribute_id,
                'sort'  => $values->first()->attribute->sort_order,
                'key'   => $values->first()->attribute->getTranslation('name', $locale),
                'value' => $values->map(fn ($v) => $v->getTranslation('value', $locale))->join(', '),
            ])->values();
    }
}
