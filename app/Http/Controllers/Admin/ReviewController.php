<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const FIT_LABELS = [
        'runs_small' => 'Hơi chật (nên tăng size)',
        'true_to_size' => 'Chuẩn size (vừa chân)',
        'runs_large' => 'Hơi rộng (nên giảm size)',
    ];

    public function index(Request $request): View
    {
        $kw = trim((string) $request->query('kw', ''));
        $likeKw = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kw).'%';
        $rating = (string) $request->query('rating', '');
        $status = (string) $request->query('status', '');
        $verified = (string) $request->query('verified', '');

        $reviews = Review::query()
            ->with([
                'sneaker' => fn ($query) => $query->withTrashed(),
                'user',
                'order',
            ])
            ->when($kw !== '', function ($query) use ($likeKw) {
                $query->where(function ($sub) use ($likeKw) {
                    $sub->whereRaw("comment LIKE ? ESCAPE '!'", [$likeKw])
                        ->orWhereHas('user', fn ($u) => $u->whereRaw("name LIKE ? ESCAPE '!'", [$likeKw])->orWhereRaw("email LIKE ? ESCAPE '!'", [$likeKw]))
                        ->orWhereHas('sneaker', fn ($s) => $s->withTrashed()->whereRaw("name LIKE ? ESCAPE '!'", [$likeKw])->orWhereRaw("style_code LIKE ? ESCAPE '!'", [$likeKw]));
                });
            })
            ->when(in_array($rating, ['1', '2', '3', '4', '5'], true), fn ($query) => $query->where('rating', (int) $rating))
            ->when($status === 'approved', fn ($query) => $query->where('is_approved', true))
            ->when($status === 'hidden', fn ($query) => $query->where('is_approved', false))
            ->when($verified === '1', fn ($query) => $query->whereNotNull('order_id'))
            ->when($verified === '0', fn ($query) => $query->whereNull('order_id'))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $fitLabels = self::FIT_LABELS;

        return view('admin.reviews.index', compact('reviews', 'kw', 'rating', 'status', 'verified', 'fitLabels'));
    }

    public function toggle(Request $request, Review $review): JsonResponse|RedirectResponse
    {
        $review->update([
            'is_approved' => ! $review->is_approved,
        ]);

        $message = $review->is_approved
            ? 'Đã duyệt hiển thị đánh giá trên trang sản phẩm.'
            : 'Đã ẩn đánh giá khỏi trang sản phẩm.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $review->id,
                'is_approved' => $review->is_approved,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('admin.reviews.index')
            ->with('ok', $message);
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return redirect()
            ->route('admin.reviews.index')
            ->with('ok', 'Đã xóa đánh giá vi phạm thành công.');
    }
}
