<?php

namespace App\Livewire\Frontend;

use App\Models\Attribute;
use App\Models\Product;
use App\Support\SiteData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ProductCatalog extends Component
{
    use WithPagination;

    private const SORTS = ['sort_order', 'newest', 'name_asc', 'name_desc'];

    #[Url(as: 'q')]
    public string $search = '';

    /** Category slug — comes from the route (/category/{slug}), not the query string. */
    public string $category = '';

    #[Url]
    public string $sort = 'sort_order';

    #[Url]
    public string $industry = '';

    /** Selected spec values: [attributeId => [valueId, ...]]. OR inside an attribute, AND between them. */
    #[Url(as: 'f')]
    public array $filters = [];

    public function mount(?string $categorySlug = null): void
    {
        $this->category = $categorySlug ?? '';
        $this->filters  = $this->cleanFilters($this->filters);
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedSort(): void { $this->resetPage(); }
    public function updatedIndustry(): void { $this->resetPage(); }

    public function toggleFilter(int $attributeId, int $valueId): void
    {
        $filters  = $this->cleanFilters($this->filters);
        $selected = $filters[$attributeId] ?? [];

        $selected = in_array($valueId, $selected, true)
            ? array_values(array_diff($selected, [$valueId]))
            : [...$selected, $valueId];

        if ($selected) {
            $filters[$attributeId] = $selected;
        } else {
            unset($filters[$attributeId]);
        }

        $this->filters = $filters;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['filters', 'industry', 'search']);
        $this->resetPage();
    }

    /** The query string is user input: keep only integer ids in the expected shape. */
    private function cleanFilters(mixed $filters): array
    {
        $clean = [];
        foreach (is_array($filters) ? $filters : [] as $attributeId => $valueIds) {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) $valueIds))));
            if ((int) $attributeId > 0 && $ids) {
                $clean[(int) $attributeId] = $ids;
            }
        }

        return $clean;
    }

    /** Everything except the spec filters — also the scope the facet counts are computed in. */
    private function baseQuery(): Builder
    {
        $query = Product::query()->where('products.is_active', true);

        if (($term = trim($this->search)) !== '') {
            $like = "%{$term}%";
            $query->where(function (Builder $q) use ($like) {
                $q->where('sku', 'like', $like);
                // Match the name in any language, so a Russian query works with the Uzbek UI.
                foreach (['uz', 'ru', 'en'] as $locale) {
                    // "column->key" compiles to the right JSON syntax on both MySQL and SQLite.
                    $q->orWhere("name->{$locale}", "like", $like)
                      ->orWhere("short_description->{$locale}", "like", $like);
                }
            });
        }

        if ($this->category !== '') {
            $query->whereHas('categories', fn (Builder $q) => $q
                ->where('slug', $this->category)
                ->orWhereHas('parent', fn (Builder $p) => $p->where('slug', $this->category)));
        }

        if ($this->industry !== '') {
            $query->whereHas('categories.industries', fn (Builder $q) => $q->where('slug', $this->industry));
        }

        return $query;
    }

    public function render()
    {
        $locale  = app()->getLocale();
        $filters = $this->cleanFilters($this->filters);
        $sort    = in_array($this->sort, self::SORTS, true) ? $this->sort : 'sort_order';

        $base  = $this->baseQuery();
        $query = clone $base;

        foreach ($filters as $valueIds) {
            $query->whereHas('attributeValues', fn (Builder $q) => $q->whereIn('attribute_values.id', $valueIds));
        }

        match ($sort) {
            'newest'    => $query->orderByDesc('created_at'),
            'name_asc'  => $query->orderBy("name->{$locale}"),
            'name_desc' => $query->orderByDesc("name->{$locale}"),
            default     => $query->orderBy('sort_order')->orderBy('id'),
        };

        $products = $query->with(['media', 'attributeValues.attribute'])->paginate(12);

        // Facets: filterable attributes with how many products (in the current category / search) carry each value.
        $facets = Attribute::where('is_active', true)
            ->where('is_filterable', true)
            ->orderBy('sort_order')
            ->with('values')
            ->get();

        $counts = DB::table('attribute_value_product')
            ->whereIn('product_id', (clone $base)->select('products.id'))
            ->groupBy('attribute_value_id')
            ->selectRaw('attribute_value_id, COUNT(*) as total')
            ->pluck('total', 'attribute_value_id');

        $facets = $facets
            ->each(fn ($attribute) => $attribute->setRelation(
                'values',
                $attribute->values->filter(fn ($v) => ($counts[$v->id] ?? 0) > 0 || in_array($v->id, $filters[$attribute->id] ?? [], true))->values()
            ))
            ->filter(fn ($attribute) => $attribute->values->isNotEmpty())
            ->values();

        return view('livewire.frontend.product-catalog', [
            'products'    => $products,
            'categories'  => SiteData::categories(),
            'industries'  => SiteData::industries(),
            'facets'      => $facets,
            'counts'      => $counts,
            'selected'    => $filters,
            'activeCount' => array_sum(array_map('count', $filters)) + ($this->industry !== '' ? 1 : 0),
        ]);
    }
}
