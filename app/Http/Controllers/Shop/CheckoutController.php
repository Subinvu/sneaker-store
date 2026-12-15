<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $summary = $this->cartService->getSummary();

        if ($summary['items'] === []) {
            return redirect()->route('shop.cart.index')
                ->with('error', 'Giỏ hàng đang trống. Vui lòng chọn sản phẩm trước khi thanh toán.');
        }

        if (! empty($summary['has_stock_issue'])) {
            return redirect()->route('shop.cart.index')
                ->with('error', 'Một số sản phẩm trong giỏ đã hết hàng hoặc vượt quá số lượng hiện có. Vui lòng điều chỉnh trước khi thanh toán.');
        }

        $user = $request->user();

        return view('shop.checkout.index', compact('summary', 'user'));
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        try {
            $order = $this->orderService->placeOrder($request->user(), $request->validated());
        } catch (RuntimeException $e) {
            return redirect()->route('shop.cart.index')
                ->with('error', $e->getMessage());
        }

        return redirect()->route('shop.checkout.success', $order)
            ->with('ok', "Đặt hàng thành công! Mã đơn hàng của bạn là {$order->order_code}.");
    }

    public function success(Order $order): View
    {
        $this->authorize('view', $order);
        $order->load('items');

        $vietQrUrl = $order->viet_qr_url;
        $bankInfo = config('shop.bank_transfer');

        return view('shop.checkout.success', compact('order', 'vietQrUrl', 'bankInfo'));
    }
}
