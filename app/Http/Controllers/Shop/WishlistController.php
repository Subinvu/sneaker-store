<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Sneaker;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $sneakers = $request->user()
            ->wishlistSneakers()
            ->where('status', '!=', 'draft')
            ->with([
                'brand',
                'category',
                'variants' => fn ($v) => $v->where('is_active', true)->with('color'),
            ])
            ->orderByPivot('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        return view('shop.wishlist.index', compact('sneakers'));
    }

    public function toggle(Request $request, Sneaker $sneaker): JsonResponse
    {
        abort_if($sneaker->status === 'draft', 404);

        $result = $request->user()->wishlistSneakers()->toggle($sneaker->id);
        $favorited = count($result['attached']) > 0;

        return response()->json([
            'ok' => true,
            'favorited' => $favorited,
            'message' => $favorited
                ? 'Đã thêm vào danh sách yêu thích.'
                : 'Đã xóa khỏi danh sách yêu thích.',
        ]);
    }
}
