<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\SneakerVariant;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(): View
    {
        $summary = $this->cartService->getSummary();

        // Gợi ý tối đa 4 mẫu giày khác nhau đang còn hàng
        $quickVariants = SneakerVariant::with(['sneaker.brand', 'color', 'size'])
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->whereHas('sneaker', fn ($q) => $q->where('status', 'active'))
            ->orderByDesc('stock')
            ->limit(40)
            ->get()
            ->unique('sneaker_id')
            ->take(4)
            ->values();

        return view('shop.cart.index', compact('summary', 'quickVariants'));
    }

    public function add(Request $request): JsonResponse|RedirectResponse
    {
        $maxPerItem = CartService::MAX_QTY_PER_ITEM;
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:sneaker_variants,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:' . $maxPerItem],
        ], [
            'variant_id.required' => 'Vui lòng chọn phiên bản màu & size giày.',
            'variant_id.exists' => 'Phiên bản sản phẩm không tồn tại.',
            'quantity.min' => 'Số lượng tối thiểu là 1.',
            'quantity.max' => "Mỗi phiên bản chỉ được mua tối đa {$maxPerItem} đôi.",
        ]);

        $variant = SneakerVariant::with(['sneaker', 'color', 'size'])
            ->findOrFail($validated['variant_id']);

        if (! $variant->is_active || ! $variant->sneaker || $variant->sneaker->status === 'draft') {
            return $this->errorResponse($request, 'Sản phẩm này hiện ngừng kinh doanh.');
        }

        $cart = $this->cartService->getItems();
        $key = (string) $variant->id;
        $newQty = ($cart[$key]['quantity'] ?? 0) + (int) $validated['quantity'];
        $sizeLabel = $variant->size->eu_size ?? '-';

        if ($variant->sneaker->status === 'out_of_stock' || $variant->stock <= 0) {
            return $this->errorResponse($request, "Size EU {$sizeLabel} hiện đã hết hàng.");
        }

        if ($newQty > $maxPerItem) {
            return $this->errorResponse($request, "Mỗi phiên bản chỉ được đặt tối đa {$maxPerItem} đôi trong giỏ hàng.");
        }

        if ($newQty > $variant->stock) {
            return $this->errorResponse($request, "Chỉ còn {$variant->stock} đôi size {$sizeLabel}.");
        }

        $cart[$key] = [
            'variant_id' => $variant->id,
            'sneaker_id' => $variant->sneaker_id,
            'slug' => $variant->sneaker->slug,
            'name' => $variant->sneaker->name,
            'sku' => $variant->sku,
            'color' => $variant->color->name ?? 'Mặc định',
            'size' => $sizeLabel,
            'price' => $variant->final_price,
            'thumb_url' => $variant->sneaker->thumb_url,
            'quantity' => $newQty,
        ];

        session()->put('cart', $cart);
        $summary = $this->cartService->getSummary();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'Đã thêm vào giỏ hàng!',
                'cart_count' => $summary['cart_count'],
                'subtotal' => $summary['subtotal'],
                'discount' => $summary['discount'],
                'shipping_fee' => $summary['shipping_fee'],
                'total' => $summary['total'],
                'item' => $summary['items'][$key] ?? null,
            ]);
        }

        return redirect()->route('shop.cart.index')->with('ok', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $maxPerItem = CartService::MAX_QTY_PER_ITEM;
        $validated = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:' . $maxPerItem],
        ], [
            'variant_id.required' => 'Thiếu mã phiên bản sản phẩm.',
            'quantity.integer' => 'Số lượng phải là số nguyên hợp lệ.',
            'quantity.min' => 'Số lượng không hợp lệ.',
            'quantity.max' => "Mỗi phiên bản chỉ được đặt tối đa {$maxPerItem} đôi.",
        ]);

        $cart = $this->cartService->getItems();
        $key = (string) $validated['variant_id'];

        if (! isset($cart[$key])) {
            return $this->errorResponse($request, 'Sản phẩm không có trong giỏ hàng.', 404);
        }

        $qty = (int) $validated['quantity'];
        if ($qty === 0) {
            unset($cart[$key]);
            session()->put('cart', $cart);
            $summary = $this->cartService->getSummary();

            return $this->summaryResponse($request, 'Đã xóa sản phẩm khỏi giỏ hàng.', $summary);
        }

        $variant = SneakerVariant::with(['sneaker', 'size'])->find($validated['variant_id']);
        $availableStock = ($variant && $variant->is_active && $variant->sneaker && $variant->sneaker->status === 'active')
            ? (int) $variant->stock
            : 0;

        if (! $variant || $qty > $availableStock) {
            $size = $variant?->size?->eu_size ?? '-';

            return $this->errorResponse(
                $request,
                $availableStock <= 0
                    ? "Size EU {$size} hiện đã hết hàng."
                    : "Chỉ còn {$availableStock} đôi size {$size}."
            );
        }

        $cart[$key]['quantity'] = $qty;
        session()->put('cart', $cart);
        $summary = $this->cartService->getSummary();

        return $this->summaryResponse($request, 'Đã cập nhật số lượng.', $summary, $key);
    }

    public function remove(Request $request, string $key): JsonResponse|RedirectResponse
    {
        $cart = $this->cartService->getItems();
        unset($cart[$key]);
        session()->put('cart', $cart);

        $summary = $this->cartService->getSummary();

        return $this->summaryResponse($request, 'Đã xóa sản phẩm khỏi giỏ hàng.', $summary);
    }

    public function applyCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $code = (string) $request->input('code', '');
        $summary = $this->cartService->getSummary();

        if ($summary['subtotal'] <= 0) {
            return $this->errorResponse($request, 'Giỏ hàng đang trống, không thể áp mã giảm giá.');
        }

        $check = $this->cartService->validateCoupon($code, $summary['subtotal']);
        if (! $check['valid']) {
            return $this->errorResponse($request, $check['message']);
        }

        session()->put('coupon_code', $check['coupon']->code);
        $updated = $this->cartService->getSummary();

        return $this->summaryResponse($request, $check['message'], $updated);
    }

    public function removeCoupon(Request $request): JsonResponse|RedirectResponse
    {
        session()->forget('coupon_code');
        $summary = $this->cartService->getSummary();

        return $this->summaryResponse($request, 'Đã gỡ mã giảm giá.', $summary);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    private function summaryResponse(
        Request $request,
        string $message,
        array $summary,
        ?string $itemKey = null
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            $item = $itemKey !== null ? ($summary['items'][$itemKey] ?? null) : null;

            return response()->json([
                'ok' => true,
                'message' => $message,
                'cart_count' => $summary['cart_count'],
                'subtotal' => $summary['subtotal'],
                'discount' => $summary['discount'],
                'shipping_fee' => $summary['shipping_fee'],
                'total' => $summary['total'],
                'coupon_code' => $summary['coupon_code'],
                'coupon_error' => $summary['coupon_error'],
                'has_stock_issue' => $summary['has_stock_issue'],
                'free_shipping_remaining' => $summary['free_shipping_remaining'],
                'line_total' => $item ? ((int) $item['price'] * (int) $item['quantity']) : 0,
                'item_stock' => $item ? (int) $item['stock'] : 0,
                'item_stock_issue' => $item ? (bool) ($item['stock_issue'] ?? false) : false,
            ]);
        }

        return back()->with('ok', $message);
    }

    private function errorResponse(Request $request, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], $status);
        }

        return back()->with('error', $message);
    }
}
