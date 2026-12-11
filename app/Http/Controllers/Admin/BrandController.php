<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Models\Brand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        $kw = trim((string) $request->query('kw', ''));
        $likeKw = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kw).'%';

        $brands = Brand::query()
            ->withCount('sneakers')
            ->when($kw !== '', function ($query) use ($likeKw) {
                $query->where(function ($sub) use ($likeKw) {
                    $sub->whereRaw("name LIKE ? ESCAPE '!'", [$likeKw])
                        ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$likeKw]);
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.brands.index', compact('brands', 'kw'));
    }

    public function create(): View
    {
        return view('admin.brands.create');
    }

    public function store(BrandRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $logoPath = null;

        if ($request->hasFile('logo')) {
            $logoPath = $request->file('logo')->store('brands', 'public');
        }

        Brand::create([
            'name' => $data['name'],
            'slug' => $this->makeUniqueSlug($data['slug'] ?: $data['name']),
            'logo_path' => $logoPath,
            'description' => $data['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.brands.index')
            ->with('ok', 'Đã thêm thương hiệu mới thành công.');
    }

    public function edit(Brand $brand): View
    {
        $brand->loadCount('sneakers');

        return view('admin.brands.edit', compact('brand'));
    }

    public function update(BrandRequest $request, Brand $brand): RedirectResponse
    {
        $data = $request->validated();
        $logoPath = $brand->logo_path;

        if ($request->hasFile('logo')) {
            $this->deleteLocalPublicFile($brand->logo_path);
            $logoPath = $request->file('logo')->store('brands', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteLocalPublicFile($brand->logo_path);
            $logoPath = null;
        }

        $brand->update([
            'name' => $data['name'],
            'slug' => $this->makeUniqueSlug($data['slug'] ?: $data['name'], $brand->id),
            'logo_path' => $logoPath,
            'description' => $data['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.brands.index')
            ->with('ok', 'Đã cập nhật thương hiệu thành công.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $name = $brand->name;
        $this->deleteLocalPublicFile($brand->logo_path);
        $brand->delete();

        return redirect()
            ->route('admin.brands.index')
            ->with('ok', "Đã xóa thương hiệu \"{$name}\".");
    }

    private function makeUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($source), 110, '');
        if ($base === '') {
            $base = 'thuong-hieu';
        }

        $slug = $base;
        $counter = 2;

        while (
            Brand::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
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
