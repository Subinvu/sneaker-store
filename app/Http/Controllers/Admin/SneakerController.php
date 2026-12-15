<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SneakerRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Models\Sneaker;
use App\Models\SneakerImage;
use App\Models\SneakerVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class SneakerController extends Controller
{
    public function index(Request $request): View
    {
        $isTrash = $request->boolean('trash');
        $kw = trim((string) $request->query('kw', ''));
        $brandId = $request->query('brand_id');
        $categoryId = $request->query('category_id');
        $status = $request->query('status');
        $gender = $request->query('gender');

        $query = ($isTrash ? Sneaker::onlyTrashed() : Sneaker::query())
            ->with(['brand', 'category', 'images'])
            ->withSum('variants', 'stock')
            ->withCount('variants')
            ->when($kw !== '', function ($q) use ($kw): void {
                $q->where(function ($sub) use ($kw): void {
                    $sub->where('name', 'like', "%{$kw}%")
                        ->orWhere('style_code', 'like', "%{$kw}%")
                        ->orWhere('silhouette', 'like', "%{$kw}%");
                });
            })
            ->when($brandId, fn ($q) => $q->where('brand_id', $brandId))
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($gender, fn ($q) => $q->where('gender', $gender));

        $sneakers = ($isTrash ? $query->latest('deleted_at') : $query->latest('id'))
            ->paginate(10)
            ->withQueryString();

        $activeCount = Sneaker::count();
        $trashedCount = Sneaker::onlyTrashed()->count();
        $brands = Brand::orderBy('name')->get(['id', 'name']);
        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('admin.sneakers.index', compact(
            'sneakers',
            'isTrash',
            'activeCount',
            'trashedCount',
            'brands',
            'categories',
            'kw',
            'brandId',
            'categoryId',
            'status',
            'gender'
        ));
    }

    public function create(): View
    {
        $sneaker = new Sneaker([
            'gender' => 'unisex',
            'fit_note' => 'true_to_size',
            'status' => 'active',
            'is_featured' => false,
        ]);

        return view('admin.sneakers.create', array_merge(
            ['sneaker' => $sneaker],
            $this->formReferenceData()
        ));
    }

    public function store(SneakerRequest $request): RedirectResponse
    {
        $data = $this->extractSneakerData($request);
        $data['slug'] = $this->makeUniqueSlug($data['name']);
        $data['style_code'] = $this->generateUniqueStyleCode($data['brand_id'] ?? null);

        $uploadedPaths = [];

        try {
            $sneaker = DB::transaction(function () use ($request, $data, &$uploadedPaths): Sneaker {
                if ($request->hasFile('thumbnail')) {
                    $thumbPath = $request->file('thumbnail')->store('sneakers', 'public');
                    $uploadedPaths[] = $thumbPath;
                    $data['thumbnail_path'] = $thumbPath;
                }

                $sneaker = Sneaker::create($data);

                $this->syncVariants($sneaker, $request->input('variants', []));
                $galleryPaths = $this->storeGalleryImages($sneaker, $request, $uploadedPaths);

                // Nếu Admin chỉ upload ảnh Gallery mà không chọn Thumbnail riêng -> tự dùng ảnh Gallery đầu tiên
                if (! $sneaker->thumbnail_path && $galleryPaths !== []) {
                    $sneaker->update(['thumbnail_path' => $galleryPaths[0]]);
                }

                return $sneaker;
            });
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            throw $e;
        }

        return redirect()
            ->route('admin.sneakers.index')
            ->with('ok', "Đã thêm sản phẩm \"{$sneaker->name}\" (Mã: {$sneaker->style_code}).");
    }

    public function show(Sneaker $sneaker): View
    {
        $sneaker->load([
            'brand',
            'category',
            'images.color',
            'variants' => fn ($q) => $q->with(['color', 'size'])
                ->orderBy('color_id')
                ->orderBy('size_id'),
        ]);

        $totalStock = (int) $sneaker->variants->sum('stock');

        return view('admin.sneakers.show', compact('sneaker', 'totalStock'));
    }

    public function edit(Sneaker $sneaker): View
    {
        $sneaker->load([
            'images.color',
            'variants' => fn ($q) => $q->with(['color', 'size'])
                ->orderBy('color_id')
                ->orderBy('size_id'),
        ]);

        return view('admin.sneakers.edit', array_merge(
            ['sneaker' => $sneaker],
            $this->formReferenceData()
        ));
    }

    public function update(SneakerRequest $request, Sneaker $sneaker): RedirectResponse
    {
        $data = $this->extractSneakerData($request);
        $data['slug'] = $data['name'] !== $sneaker->name
            ? $this->makeUniqueSlug($data['name'], $sneaker->id)
            : $sneaker->slug;

        $wasOutOfStock = $sneaker->status === 'out_of_stock';
        $prevActiveStock = (int) $sneaker->variants()->where('is_active', true)->sum('stock');

        $oldThumbnail = $sneaker->thumbnail_path;
        $uploadedPaths = [];
        $thumbnailReplaced = false;

        try {
            DB::transaction(function () use ($request, $sneaker, $data, $wasOutOfStock, $prevActiveStock, &$uploadedPaths, &$thumbnailReplaced): void {
                if ($request->hasFile('thumbnail')) {
                    $newThumbPath = $request->file('thumbnail')->store('sneakers', 'public');
                    $uploadedPaths[] = $newThumbPath;
                    $data['thumbnail_path'] = $newThumbPath;
                    $thumbnailReplaced = true;
                }

                $sneaker->update($data);

                $this->syncVariants($sneaker, $request->input('variants', []));
                $galleryPaths = $this->storeGalleryImages($sneaker, $request, $uploadedPaths);

                if (! $sneaker->thumbnail_path && $galleryPaths !== []) {
                    $sneaker->update(['thumbnail_path' => $galleryPaths[0]]);
                }

                // Tự mở bán lại nếu sản phẩm trước đó hết hàng (tồn = 0) và vừa được nhập thêm hàng
                if ($wasOutOfStock && $prevActiveStock <= 0 && $sneaker->status === 'out_of_stock') {
                    $newActiveStock = (int) $sneaker->variants()->where('is_active', true)->sum('stock');
                    if ($newActiveStock > 0) {
                        $sneaker->update(['status' => 'active']);
                    }
                }
            });
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            throw $e;
        }

        if ($thumbnailReplaced && $oldThumbnail) {
            $this->deleteImageIfUnused($oldThumbnail);
        }

        return redirect()
            ->route('admin.sneakers.index')
            ->with('ok', "Đã cập nhật sản phẩm \"{$sneaker->name}\".");
    }

    public function destroy(Sneaker $sneaker): RedirectResponse
    {
        $name = $sneaker->name;
        // Xóa mềm: KHÔNG xóa file ảnh vật lý để đảm bảo khôi phục nguyên vẹn
        $sneaker->delete();

        return redirect()
            ->route('admin.sneakers.index')
            ->with('ok', "Đã chuyển sản phẩm \"{$name}\" vào thùng rác.");
    }

    public function restore(int $id): RedirectResponse
    {
        $sneaker = Sneaker::onlyTrashed()->findOrFail($id);
        $sneaker->restore();

        return redirect()
            ->route('admin.sneakers.index', ['trash' => 1])
            ->with('ok', "Đã khôi phục sản phẩm \"{$sneaker->name}\".");
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $sneaker = Sneaker::onlyTrashed()->with('images')->findOrFail($id);
        $name = $sneaker->name;

        $pathsToClean = collect([$sneaker->thumbnail_path])
            ->merge($sneaker->images->pluck('image_path'))
            ->filter()
            ->unique()
            ->values();

        $sneaker->forceDelete();

        foreach ($pathsToClean as $path) {
            $this->deleteImageIfUnused($path);
        }

        return redirect()
            ->route('admin.sneakers.index', ['trash' => 1])
            ->with('ok', "Đã xóa vĩnh viễn sản phẩm \"{$name}\".");
    }

    public function destroyImage(Sneaker $sneaker, SneakerImage $image): RedirectResponse
    {
        abort_if($image->sneaker_id !== $sneaker->id, 404);

        $imagePath = $image->image_path;
        $image->delete();

        if ($sneaker->thumbnail_path === $imagePath) {
            $nextImg = $sneaker->images()->first();
            $sneaker->update(['thumbnail_path' => $nextImg?->image_path]);
        }

        $this->deleteImageIfUnused($imagePath);

        return redirect()
            ->route('admin.sneakers.edit', $sneaker)
            ->with('ok', 'Đã xóa ảnh khỏi thư viện.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formReferenceData(): array
    {
        return [
            'brands' => Brand::orderBy('name')->get(['id', 'name', 'slug']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'colors' => Color::orderBy('name')->get(['id', 'name', 'slug', 'hex_code']),
            'sizes' => Size::orderBy('sort_order')->get(['id', 'eu_size', 'us_size', 'uk_size']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function extractSneakerData(SneakerRequest $request): array
    {
        return $request->safe()->only([
            'brand_id',
            'category_id',
            'name',
            'silhouette',
            'gender',
            'fit_note',
            'upper_material',
            'price',
            'sale_price',
            'release_date',
            'description',
            'status',
            'is_featured',
        ]);
    }

    /**
     * Tự động sinh mã sản phẩm (Style Code) duy nhất: VD NK-2026-0001, AJ-2026-0002, SNK-2026-0001.
     */
    private function generateUniqueStyleCode(?int $brandId): string
    {
        $prefixMap = [
            'nike' => 'NK',
            'air-jordan' => 'AJ',
            'adidas' => 'AD',
            'new-balance' => 'NB',
            'puma' => 'PM',
            'vans' => 'VN',
            'converse' => 'CV',
            'ananas' => 'AN',
        ];

        $prefix = 'SNK';
        if ($brandId) {
            $brand = Brand::find($brandId);
            if ($brand) {
                $prefix = $prefixMap[$brand->slug]
                    ?? strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $brand->slug) ?: 'SNK', 0, 3));
            }
        }

        $year = now()->format('Y');
        $seq = Sneaker::withTrashed()->count() + 1;

        do {
            $code = sprintf('%s-%s-%04d', $prefix, $year, $seq);
            $seq++;
        } while (Sneaker::withTrashed()->where('style_code', $code)->exists());

        return $code;
    }

    private function makeUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'sneaker';
        }

        $slug = $base;
        $counter = 2;

        while (
            Sneaker::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    /**
     * Đồng bộ biến thể Màu × Size × Giá riêng × Tồn kho và tự động sinh mã SKU duy nhất.
     *
     * @param  array<int|string, mixed>  $rows
     */
    private function syncVariants(Sneaker $sneaker, array $rows): void
    {
        $existing = $sneaker->variants()->get()->keyBy('id');
        $colors = Color::pluck('slug', 'id');
        $sizes = Size::pluck('eu_size', 'id');

        $normalized = [];
        $keptIds = [];
        $usedSkus = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = ! empty($row['id']) ? (int) $row['id'] : null;
            if ($id !== null && $existing->has($id)) {
                $keptIds[] = $id;
            } else {
                $id = null;
            }

            $colorId = (int) $row['color_id'];
            $sizeId = (int) $row['size_id'];
            $colorSlug = (string) ($colors[$colorId] ?? 'clr');
            $euSize = (string) ($sizes[$sizeId] ?? '00');

            $sku = $this->generateUniqueVariantSku($sneaker, $colorSlug, $euSize, $usedSkus);
            $usedSkus[$sku] = true;

            $normalized[] = [
                'id' => $id,
                'color_id' => $colorId,
                'size_id' => $sizeId,
                'sku' => $sku,
                'price_override' => ($row['price_override'] ?? null) !== null && $row['price_override'] !== ''
                    ? (int) $row['price_override']
                    : null,
                'stock' => (int) ($row['stock'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ];
        }

        // 1. Xóa các biến thể cũ đã bị gỡ khỏi bảng
        $toDeleteIds = $existing->keys()->diff($keptIds)->all();
        if ($toDeleteIds !== []) {
            $sneaker->variants()->whereIn('id', $toDeleteIds)->delete();
            foreach ($toDeleteIds as $deletedId) {
                $existing->forget($deletedId);
            }
        }

        // 2. Xử lý an toàn trường hợp hoán đổi cặp (Màu, Size) hoặc SKU giữa 2 dòng cũ
        $occupiedCombos = [];
        $occupiedSkus = [];
        foreach ($existing as $id => $variant) {
            $occupiedCombos["{$variant->color_id}-{$variant->size_id}"] = $id;
            $occupiedSkus[strtoupper($variant->sku)] = $id;
        }

        $recreateIds = [];
        foreach ($normalized as $item) {
            if ($item['id'] === null) {
                continue;
            }

            $combo = "{$item['color_id']}-{$item['size_id']}";
            if (isset($occupiedCombos[$combo]) && $occupiedCombos[$combo] !== $item['id']) {
                $recreateIds[] = $item['id'];
                $recreateIds[] = $occupiedCombos[$combo];
            }

            if (isset($occupiedSkus[$item['sku']]) && $occupiedSkus[$item['sku']] !== $item['id']) {
                $recreateIds[] = $item['id'];
                $recreateIds[] = $occupiedSkus[$item['sku']];
            }
        }
        $recreateIds = array_values(array_unique($recreateIds));

        if ($recreateIds !== []) {
            $sneaker->variants()->whereIn('id', $recreateIds)->delete();
        }

        // 3. Cập nhật tại chỗ biến thể giữ ID và thêm mới các biến thể mới
        foreach ($normalized as $item) {
            $attributes = [
                'color_id' => $item['color_id'],
                'size_id' => $item['size_id'],
                'sku' => $item['sku'],
                'price_override' => $item['price_override'],
                'stock' => $item['stock'],
                'is_active' => $item['is_active'],
            ];

            if ($item['id'] !== null && ! in_array($item['id'], $recreateIds, true)) {
                $existing->get($item['id'])?->update($attributes);
            } else {
                $sneaker->variants()->create($attributes);
            }
        }
    }

    /**
     * @param  array<string, bool>  $usedSkus
     */
    private function generateUniqueVariantSku(
        Sneaker $sneaker,
        string $colorSlug,
        string $euSize,
        array $usedSkus
    ): string {
        $colorCode = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $colorSlug) ?: 'CLR', 0, 3));
        $base = strtoupper("{$sneaker->style_code}-{$colorCode}-{$euSize}");
        $sku = $base;
        $counter = 2;

        while (
            isset($usedSkus[$sku]) ||
            SneakerVariant::where('sku', $sku)
                ->where('sneaker_id', '!=', $sneaker->id)
                ->exists()
        ) {
            $sku = "{$base}-{$counter}";
            $counter++;
        }

        return $sku;
    }

    /**
     * Lưu các ảnh Gallery mới tải lên (nếu có) và trả về danh sách đường dẫn đã lưu.
     *
     * @param  array<int, string>  $uploadedPaths
     * @return list<string>
     */
    private function storeGalleryImages(Sneaker $sneaker, SneakerRequest $request, array &$uploadedPaths): array
    {
        if (! $request->hasFile('gallery')) {
            return [];
        }

        $savedPaths = [];
        $nextOrder = ((int) $sneaker->images()->max('sort_order')) + 1;
        $colorId = $request->input('gallery_color_id');
        $caption = $request->input('gallery_caption');

        foreach ($request->file('gallery') as $file) {
            $path = $file->store('sneakers/gallery', 'public');
            $uploadedPaths[] = $path;
            $savedPaths[] = $path;

            $sneaker->images()->create([
                'color_id' => $colorId ?: null,
                'image_path' => $path,
                'caption' => $caption ?: null,
                'sort_order' => $nextOrder++,
            ]);
        }

        return $savedPaths;
    }

    /**
     * Xóa file ảnh vật lý trên disk public nếu không phải URL ngoài
     * và không còn bản ghi Sneaker / SneakerImage nào khác dùng chung.
     */
    private function deleteImageIfUnused(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        $usedBySneaker = Sneaker::withTrashed()->where('thumbnail_path', $path)->exists();
        $usedByGallery = SneakerImage::where('image_path', $path)->exists();

        if (! $usedBySneaker && ! $usedByGallery && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
