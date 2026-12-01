<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Attribute;
use App\Models\Product;
use App\Models\Slide;
use App\Support\SiteData;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        // One hero carousel: banner-layout slides first (the base slide leads), then the wide
        // image banners (the henex.cn ones by default).
        $activeSlides = Slide::where('is_active', true)->ordered()->with('media')->get();
        $slides = $activeSlides->where('kind', Slide::KIND_BANNER)
            ->concat($activeSlides->where('kind', Slide::KIND_IMAGE)->filter(fn ($slide) => $slide->imageUrl()))
            ->values();

        $featuredProducts = Product::where('is_featured', true)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->with(['media', 'attributeValues.attribute'])
            ->limit(8)
            ->get();

        // Category cards show the category's own image when it has one…
        SiteData::categories()->loadMissing('media');

        // …and otherwise one representative product photo of that category.
        $coverIds = DB::table('category_product')
            ->join('products', 'products.id', '=', 'category_product.product_id')
            ->where('products.is_active', true)
            ->groupBy('category_product.category_id')
            ->selectRaw('category_product.category_id, MIN(category_product.product_id) as product_id')
            ->pluck('product_id', 'category_id');

        $covers = Product::with('media')->findMany($coverIds->values()->unique())->keyBy('id');
        $categoryCovers = $coverIds->map(fn ($productId) => $covers->get($productId));

        // "Start from what you need": the first filterable attributes as quick links into the catalog.
        $specAttributes = Attribute::where('is_active', true)
            ->where('is_filterable', true)
            ->orderBy('sort_order')
            ->with('values')
            ->limit(3)
            ->get();

        $latestArticles = Article::where('is_published', true)
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        return view('pages.home', [
            'slides'           => $slides,
            'featuredProducts' => $featuredProducts,
            'categoryCovers'   => $categoryCovers,
            'specAttributes'   => $specAttributes,
            'latestArticles'   => $latestArticles,
            'productCount'     => Product::where('is_active', true)->count(),
            'regionCount'      => SiteData::regions()->count(),
        ]);
    }
}
