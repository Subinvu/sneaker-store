<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\Size;
use App\Models\Sneaker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const GENDERS = [
        'men' => 'Nam',
        'women' => 'Nữ',
        'unisex' => 'Unisex',
        'kids' => 'Trẻ em',
    ];

    private const SORTS = [
        'newest' => 'Mới nhất',
        'price_asc' => 'Giá thấp đến cao',
        'price_desc' => 'Giá cao đến thấp',
    ];

    public function index(Request $request): View
    {
        $kw = trim((string) $request->query('kw', ''));
        $brandSlug = trim((string) $request->query('brand', ''));
        $categorySlug = trim((string) $request->query('category', ''));
        $gender = trim((string) $request->query('gender', ''));
        $colorFilter = trim((string) $request->query('color', ''));
        $sizeId = $request->query('size');
        $minPrice = $request->query('min_price');
        $maxPrice = $request->query('max_price');
        $onSale = $request->boolean('sale');
        $sort = (string) $request->query('sort', 'newest');

        if (! array_key_exists($sort, self::SORTS)) {
            $sort = 'newest';
        }

        $query = Sneaker::whereIn('status', ['active', 'out_of_stock'])
            ->with([
                'brand',
                'category',
                'variants' => fn ($v) => $v->where('is_active', true)->with('color'),
            ])
            ->withSum(['variants as total_stock' => fn ($v) => $v->where('is_active', true)], 'stock')
            ->when($kw !== '', function ($q) use ($kw) {
                $like = '%' . $kw . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('name', 'like', $like)
                        ->orWhere('style_code', 'like', $like)
                        ->orWhere('silhouette', 'like', $like)
                        ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like));
                });
            })
            ->when($brandSlug !== '', fn ($q) => $q->whereHas('brand', fn ($b) => $b->where('slug', $brandSlug)))
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)))
            ->when(array_key_exists($gender, self::GENDERS), fn ($q) => $q->where('gender', $gender))
            ->when($colorFilter !== '', function ($q) use ($colorFilter) {
                $q->whereHas('variants', function ($v) use ($colorFilter) {
                    $v->where('is_active', true)
                        ->when(
                            ctype_digit($colorFilter),
                            fn ($sub) => $sub->where('color_id', (int) $colorFilter),
                            fn ($sub) => $sub->whereHas('color', fn ($c) => $c->where('slug', $colorFilter))
                        );
                });
            })
            ->when($sizeId !== null && $sizeId !== '' && ctype_digit((string) $sizeId), function ($q) use ($sizeId) {
                $q->whereHas('variants', fn ($v) => $v->where('is_active', true)
                    ->where('size_id', (int) $sizeId)
                    ->where('stock', '>', 0));
            })
            ->when($minPrice !== null && $minPrice !== '' && is_numeric($minPrice) && (int) $minPrice >= 0, function ($q) use ($minPrice) {
                $q->whereRaw('COALESCE(sale_price, price) >= ?', [(int) $minPrice]);
            })
            ->when($maxPrice !== null && $maxPrice !== '' && is_numeric($maxPrice) && (int) $maxPrice >= 0, function ($q) use ($maxPrice) {
                $q->whereRaw('COALESCE(sale_price, price) <= ?', [(int) $maxPrice]);
            })
            ->when($onSale, fn ($q) => $q->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price'));

        match ($sort) {
            'price_asc' => $query->orderByRaw('COALESCE(sale_price, price) ASC')->orderByDesc('id'),
            'price_desc' => $query->orderByRaw('COALESCE(sale_price, price) DESC')->orderByDesc('id'),
            default => $query->latest('id'),
        };

        $sneakers = $query->paginate(12)->withQueryString();

        $brands = Brand::withCount(['sneakers' => fn ($q) => $q->whereIn('status', ['active', 'out_of_stock'])])
            ->orderBy('name')
            ->get();

        $categories = Category::withCount(['sneakers' => fn ($q) => $q->whereIn('status', ['active', 'out_of_stock'])])
            ->orderBy('name')
            ->get();

        $colors = Color::orderBy('name')->get();
        $sizes = Size::orderBy('sort_order')->get();

        $wishlistIds = auth()->check()
            ? auth()->user()->wishlistSneakers()->pluck('sneakers.id')->all()
            : [];

        $activeFilters = $this->buildActiveFilters($request, $brands, $categories, $colors, $sizes);

        return view('shop.products.index', [
            'sneakers' => $sneakers,
            'brands' => $brands,
            'categories' => $categories,
            'colors' => $colors,
            'sizes' => $sizes,
            'genders' => self::GENDERS,
            'sorts' => self::SORTS,
            'currentSort' => $sort,
            'wishlistIds' => $wishlistIds,
            'activeFilters' => $activeFilters,
        ]);
    }

    public function ajaxSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $like = '%' . $q . '%';

        $sneakers = Sneaker::active()
            ->with('brand')
            ->where(function ($sub) use ($like) {
                $sub->where('name', 'like', $like)
                    ->orWhere('style_code', 'like', $like)
                    ->orWhere('silhouette', 'like', $like)
                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', $like));
            })
            ->latest('id')
            ->take(6)
            ->get();

        $results = $sneakers->map(fn (Sneaker $sneaker): array => [
            'name' => $sneaker->name,
            'brand' => $sneaker->brand?->name ?? 'SneakerHub',
            'style_code' => $sneaker->style_code,
            'price_formatted' => $this->formatVnd($sneaker->effective_price),
            'thumb_url' => $sneaker->thumb_url,
            'url' => route('shop.products.show', $sneaker->slug),
        ])->values();

        return response()->json($results);
    }

    public function show(Sneaker $sneaker): View
    {
        abort_if($sneaker->status === 'draft', 404);

        $sneaker->load([
            'brand',
            'category',
            'images' => fn ($q) => $q->with('color')->orderBy('sort_order')->orderBy('id'),
            'variants' => fn ($q) => $q->where('is_active', true)->with(['color', 'size']),
        ]);

        $sortedVariants = $sneaker->variants
            ->filter(fn ($v) => $v->color && $v->size)
            ->sortBy(fn ($v) => [$v->size->sort_order, $v->id])
            ->values();

        $availableColors = $sortedVariants
            ->pluck('color')
            ->unique('id')
            ->values();

        $totalStock = (int) $sortedVariants->sum('stock');
        $isOutOfStock = $sneaker->status === 'out_of_stock' || $totalStock <= 0;

        $firstInStockVariant = $sortedVariants->first(fn ($v) => $v->stock > 0);
        $initialColorId = $firstInStockVariant?->color_id ?? $availableColors->first()?->id;

        $imagesPayload = $sneaker->images->map(fn ($img): array => [
            'url' => $img->image_url,
            'caption' => $img->caption ?? $sneaker->name,
            'color_id' => $img->color_id,
        ])->values();

        if ($sneaker->thumbnail_path && ! $imagesPayload->contains('url', $sneaker->thumb_url)) {
            $imagesPayload->prepend([
                'url' => $sneaker->thumb_url,
                'caption' => $sneaker->name,
                'color_id' => null,
            ]);
            $imagesPayload = $imagesPayload->values();
        } elseif ($imagesPayload->isEmpty()) {
            $imagesPayload = collect([[
                'url' => $sneaker->thumb_url,
                'caption' => $sneaker->name,
                'color_id' => null,
            ]]);
        }

        $variantsPayload = $sortedVariants->map(function ($variant) use ($sneaker): array {
            $finalPrice = (int) ($variant->price_override ?? $sneaker->effective_price);

            return [
                'id' => $variant->id,
                'color_id' => $variant->color_id,
                'color_name' => $variant->color->name,
                'size_id' => $variant->size_id,
                'eu_size' => $variant->size->eu_size,
                'sort_order' => $variant->size->sort_order,
                'sku' => $variant->sku,
                'stock' => $variant->stock,
                'final_price' => $finalPrice,
                'price_formatted' => $this->formatVnd($finalPrice),
            ];
        })->values();

        $pdpPayload = [
            'sneaker_id' => $sneaker->id,
            'base_price' => $sneaker->effective_price,
            'base_price_formatted' => $this->formatVnd($sneaker->effective_price),
            'original_price' => (int) $sneaker->price,
            'original_price_formatted' => $this->formatVnd((int) $sneaker->price),
            'discount_percent' => $sneaker->discount_percent,
            'is_out_of_stock' => $isOutOfStock,
            'initial_color_id' => $initialColorId,
            'cart_add_url' => Route::has('shop.cart.add') ? route('shop.cart.add') : '',
            'images' => $imagesPayload,
            'variants' => $variantsPayload,
        ];

        $allSizes = Size::orderBy('sort_order')->get();

        $reviewStatsRow = $sneaker->reviews()
            ->approved()
            ->selectRaw("
                COUNT(*) as total,
                AVG(rating) as avg_rating,
                SUM(CASE WHEN fit_feedback = 'runs_small' THEN 1 ELSE 0 END) as runs_small_count,
                SUM(CASE WHEN fit_feedback = 'true_to_size' THEN 1 ELSE 0 END) as true_to_size_count,
                SUM(CASE WHEN fit_feedback = 'runs_large' THEN 1 ELSE 0 END) as runs_large_count
            ")
            ->first();

        $reviewTotal = (int) ($reviewStatsRow->total ?? 0);
        $fitAnswered = (int) ($reviewStatsRow->runs_small_count ?? 0)
            + (int) ($reviewStatsRow->true_to_size_count ?? 0)
            + (int) ($reviewStatsRow->runs_large_count ?? 0);

        $reviewStats = [
            'total' => $reviewTotal,
            'avg_rating' => $reviewTotal > 0 ? round((float) $reviewStatsRow->avg_rating, 1) : 0.0,
            'fit_answered' => $fitAnswered,
            'runs_small_count' => (int) ($reviewStatsRow->runs_small_count ?? 0),
            'true_to_size_count' => (int) ($reviewStatsRow->true_to_size_count ?? 0),
            'runs_large_count' => (int) ($reviewStatsRow->runs_large_count ?? 0),
        ];

        $reviews = $sneaker->reviews()
            ->approved()
            ->with('user')
            ->latest('id')
            ->paginate(8, ['*'], 'reviews_page')
            ->withQueryString();

        $userReview = null;
        $hasCompletedOrder = false;
        $isWishlisted = false;
        $wishlistIds = [];

        if (auth()->check()) {
            $user = auth()->user();
            $userReview = $sneaker->reviews()->where('user_id', $user->id)->first();
            $hasCompletedOrder = Order::where('user_id', $user->id)
                ->where('order_status', 'completed')
                ->whereHas('items', fn ($q) => $q->where('sneaker_id', $sneaker->id))
                ->exists();
            $wishlistIds = $user->wishlistSneakers()->pluck('sneakers.id')->all();
            $isWishlisted = in_array($sneaker->id, $wishlistIds, true);
        }

        $relatedSneakers = Sneaker::active()
            ->where('id', '!=', $sneaker->id)
            ->when($sneaker->brand_id || $sneaker->category_id, function ($q) use ($sneaker) {
                $q->where(function ($sub) use ($sneaker) {
                    if ($sneaker->brand_id) {
                        $sub->where('brand_id', $sneaker->brand_id);
                    }
                    if ($sneaker->category_id) {
                        $sub->orWhere('category_id', $sneaker->category_id);
                    }
                });
            })
            ->with([
                'brand',
                'category',
                'variants' => fn ($v) => $v->where('is_active', true)->with('color'),
            ])
            ->when(
                $sneaker->brand_id,
                fn ($q) => $q->orderByRaw('CASE WHEN brand_id = ? THEN 0 ELSE 1 END', [$sneaker->brand_id])
            )
            ->latest('id')
            ->take(4)
            ->get();

        return view('shop.products.show', [
            'sneaker' => $sneaker,
            'sortedVariants' => $sortedVariants,
            'availableColors' => $availableColors,
            'initialColorId' => $initialColorId,
            'totalStock' => $totalStock,
            'isOutOfStock' => $isOutOfStock,
            'pdpPayload' => $pdpPayload,
            'allSizes' => $allSizes,
            'reviews' => $reviews,
            'reviewStats' => $reviewStats,
            'userReview' => $userReview,
            'hasCompletedOrder' => $hasCompletedOrder,
            'isWishlisted' => $isWishlisted,
            'wishlistIds' => $wishlistIds,
            'relatedSneakers' => $relatedSneakers,
            'genders' => self::GENDERS,
        ]);
    }

    /**
     * @return list<array{label: string, remove_url: string}>
     */
    private function buildActiveFilters(
        Request $request,
        $brands,
        $categories,
        $colors,
        $sizes
    ): array {
        $chips = [];
        $query = $request->query();
        unset($query['page']);

        $makeRemoveUrl = function (array $keys) use ($query): string {
            $next = $query;
            foreach ($keys as $key) {
                unset($next[$key]);
            }

            return route('shop.products.index', $next);
        };

        $kw = trim((string) $request->query('kw', ''));
        if ($kw !== '') {
            $chips[] = ['label' => 'Từ khóa: ' . $kw, 'remove_url' => $makeRemoveUrl(['kw'])];
        }

        $brandSlug = trim((string) $request->query('brand', ''));
        if ($brandSlug !== '') {
            $brandName = $brands->firstWhere('slug', $brandSlug)?->name ?? $brandSlug;
            $chips[] = ['label' => 'Hãng: ' . $brandName, 'remove_url' => $makeRemoveUrl(['brand'])];
        }

        $categorySlug = trim((string) $request->query('category', ''));
        if ($categorySlug !== '') {
            $categoryName = $categories->firstWhere('slug', $categorySlug)?->name ?? $categorySlug;
            $chips[] = ['label' => 'Danh mục: ' . $categoryName, 'remove_url' => $makeRemoveUrl(['category'])];
        }

        $gender = trim((string) $request->query('gender', ''));
        if (array_key_exists($gender, self::GENDERS)) {
            $chips[] = ['label' => 'Giới tính: ' . self::GENDERS[$gender], 'remove_url' => $makeRemoveUrl(['gender'])];
        }

        $colorFilter = trim((string) $request->query('color', ''));
        if ($colorFilter !== '') {
            $colorModel = ctype_digit($colorFilter)
                ? $colors->firstWhere('id', (int) $colorFilter)
                : $colors->firstWhere('slug', $colorFilter);
            $chips[] = ['label' => 'Màu: ' . ($colorModel?->name ?? $colorFilter), 'remove_url' => $makeRemoveUrl(['color'])];
        }

        $sizeId = $request->query('size');
        if ($sizeId !== null && $sizeId !== '' && ctype_digit((string) $sizeId)) {
            $sizeModel = $sizes->firstWhere('id', (int) $sizeId);
            $chips[] = ['label' => 'Size: EU ' . ($sizeModel?->eu_size ?? $sizeId), 'remove_url' => $makeRemoveUrl(['size'])];
        }

        $minPrice = $request->query('min_price');
        if ($minPrice !== null && $minPrice !== '' && is_numeric($minPrice) && (int) $minPrice >= 0) {
            $chips[] = ['label' => 'Từ: ' . $this->formatVnd((int) $minPrice), 'remove_url' => $makeRemoveUrl(['min_price'])];
        }

        $maxPrice = $request->query('max_price');
        if ($maxPrice !== null && $maxPrice !== '' && is_numeric($maxPrice) && (int) $maxPrice >= 0) {
            $chips[] = ['label' => 'Đến: ' . $this->formatVnd((int) $maxPrice), 'remove_url' => $makeRemoveUrl(['max_price'])];
        }

        if ($request->boolean('sale')) {
            $chips[] = ['label' => 'Đang giảm giá', 'remove_url' => $makeRemoveUrl(['sale'])];
        }

        return $chips;
    }

    private function formatVnd(int $amount): string
    {
        return number_format($amount, 0, ',', '.') . ' ₫';
    }
}
