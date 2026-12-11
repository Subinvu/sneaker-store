<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BannerRequest;
use App\Models\Banner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BannerController extends Controller
{
    /**
     * @var array<string, array{label: string, badge: string}>
     */
    public const POSITIONS = [
        'hero' => [
            'label' => 'Hero đầu trang',
            'badge' => 'sh-badge-info',
        ],
        'promo_bar' => [
            'label' => 'Thanh khuyến mãi',
            'badge' => 'sh-badge-warning',
        ],
        'mid_section' => [
            'label' => 'Khu vực giữa trang',
            'badge' => 'sh-badge-neutral',
        ],
    ];

    public function index(Request $request): View
    {
        $kw = trim((string) $request->query('kw', ''));
        $likeKw = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kw).'%';
        $position = (string) $request->query('position', '');
        $status = (string) $request->query('status', '');

        $banners = Banner::query()
            ->when($kw !== '', function ($query) use ($likeKw) {
                $query->where(function ($sub) use ($likeKw) {
                    $sub->whereRaw("title LIKE ? ESCAPE '!'", [$likeKw])
                        ->orWhereRaw("subtitle LIKE ? ESCAPE '!'", [$likeKw]);
                });
            })
            ->when(array_key_exists($position, self::POSITIONS), fn ($query) => $query->where('position', $position))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('position')
            ->orderBy('sort_order')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $positions = self::POSITIONS;

        return view('admin.banners.index', compact('banners', 'kw', 'position', 'status', 'positions'));
    }

    public function create(): View
    {
        $positions = self::POSITIONS;

        return view('admin.banners.create', compact('positions'));
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $request->file('image')->store('banners', 'public');

        Banner::create([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'image_path' => $imagePath,
            'link_url' => $data['link_url'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'position' => $data['position'],
            'sort_order' => (int) $data['sort_order'],
            'is_active' => (bool) $data['is_active'],
        ]);

        return redirect()
            ->route('admin.banners.index')
            ->with('ok', 'Đã thêm banner mới thành công.');
    }

    public function edit(Banner $banner): View
    {
        $positions = self::POSITIONS;

        return view('admin.banners.edit', compact('banner', 'positions'));
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $data = $request->validated();
        $imagePath = $banner->image_path;

        if ($request->hasFile('image')) {
            $this->deleteLocalPublicFile($banner->image_path);
            $imagePath = $request->file('image')->store('banners', 'public');
        }

        $banner->update([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'image_path' => $imagePath,
            'link_url' => $data['link_url'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'position' => $data['position'],
            'sort_order' => (int) $data['sort_order'],
            'is_active' => (bool) $data['is_active'],
        ]);

        return redirect()
            ->route('admin.banners.index')
            ->with('ok', 'Đã cập nhật banner thành công.');
    }

    public function toggle(Request $request, Banner $banner): JsonResponse|RedirectResponse
    {
        $banner->update([
            'is_active' => ! $banner->is_active,
        ]);

        $message = $banner->is_active
            ? "Đã bật hiển thị banner \"{$banner->title}\"."
            : "Đã ẩn banner \"{$banner->title}\" khỏi trang chủ.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $banner->id,
                'is_active' => $banner->is_active,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('admin.banners.index')
            ->with('ok', $message);
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $title = $banner->title;
        $this->deleteLocalPublicFile($banner->image_path);
        $banner->delete();

        return redirect()
            ->route('admin.banners.index')
            ->with('ok', "Đã xóa banner \"{$title}\".");
    }

    private function deleteLocalPublicFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
