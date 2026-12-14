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

        if ($existing) {
            // Giữ nguyên trạng thái duyệt hiện tại (nếu Admin đã ẩn thì không cho khách tự kích hoạt lại)
            $existing->update($attributes);
        } else {
            Review::create(array_merge($attributes, [
                'user_id' => $userId,
                'sneaker_id' => $sneaker->id,
                'is_approved' => true,
            ]));
        }

        return redirect()
            ->to(route('shop.products.show', $sneaker->slug) . '#reviews')
            ->with('ok', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
    }
}
