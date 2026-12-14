<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $kw = trim((string) $request->query('kw', ''));
        $likeKw = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kw).'%';

        $categories = Category::query()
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

        return view('admin.categories.index', compact('categories', 'kw'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Category::create([
            'name' => $data['name'],
            'slug' => $this->makeUniqueSlug($data['slug'] ?: $data['name']),
            'description' => $data['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('ok', 'Đã thêm danh mục mới thành công.');
    }

    public function edit(Category $category): View
    {
        $category->loadCount('sneakers');

        return view('admin.categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();

        $category->update([
            'name' => $data['name'],
            'slug' => $this->makeUniqueSlug($data['slug'] ?: $data['name'], $category->id),
            'description' => $data['description'] ?? null,
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('ok', 'Đã cập nhật danh mục thành công.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('ok', "Đã xóa danh mục \"{$name}\".");
    }

    private function makeUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($source), 130, '');
        if ($base === '') {
            $base = 'danh-muc';
        }

        $slug = $base;
        $counter = 2;

        while (
            Category::query()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
