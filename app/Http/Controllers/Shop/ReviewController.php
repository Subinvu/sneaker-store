<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\ReviewRequest;
use App\Models\Order;
use App\Models\Review;
use App\Models\Sneaker;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Sneaker $sneaker): RedirectResponse
    {
        abort_if($sneaker->status === 'draft', 404);

        $userId = $request->user()->id;

        $verifiedOrderId = Order::where('user_id', $userId)
            ->where('order_status', 'completed')
            ->whereHas('items', fn ($q) => $q->where('sneaker_id', $sneaker->id))
            ->latest('id')
            ->value('id');

        if (! $verifiedOrderId) {
            return redirect()
                ->to(route('shop.products.show', $sneaker->slug) . '#reviews')
                ->with('error', 'Chỉ khách hàng đã mua và hoàn thành đơn hàng cho sản phẩm này mới có thể gửi đánh giá.');
        }

        $validated = $request->validated();

        $existing = Review::where('user_id', $userId)
            ->where('sneaker_id', $sneaker->id)
            ->first();

        $attributes = [
            'order_id' => $verifiedOrderId,
            'rating' => (int) $validated['rating'],
            'fit_feedback' => $validated['fit_feedback'] ?? null,
            'comment' => isset($validated['comment']) ? trim((string) $validated['comment']) : null,
        ];

        $flashMessage = 'Cảm ơn bạn đã gửi đánh giá sản phẩm!';

        if ($existing) {
            // Giữ nguyên trạng thái duyệt hiện tại (nếu Admin đã ẩn thì không cho khách tự kích hoạt lại)
            $existing->update($attributes);
            if (! $existing->is_approved) {
                $flashMessage = 'Đã cập nhật đánh giá. Đánh giá của bạn hiện đang tạm ẩn chờ kiểm duyệt.';
            } else {
                $flashMessage = 'Đã cập nhật đánh giá sản phẩm thành công!';
            }
        } else {
            Review::create(array_merge($attributes, [
                'user_id' => $userId,
                'sneaker_id' => $sneaker->id,
                'is_approved' => true,
            ]));
        }

        return redirect()
            ->to(route('shop.products.show', $sneaker->slug) . '#reviews')
            ->with('ok', $flashMessage);
    }
}
