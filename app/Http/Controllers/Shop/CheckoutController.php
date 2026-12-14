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

        $vietQrUrl = null;
        if ($order->payment_method === 'bank_transfer') {
            $bankCode = 'MB';
            $accountNo = '0901234567';
            $accountName = 'SNEAKERHUB VN';
            $amount = (int) $order->total_amount;
            $addInfo = "Thanh toan {$order->order_code}";

            $vietQrUrl = sprintf(
                'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
                $bankCode,
                $accountNo,
                $amount,
                rawurlencode($addInfo),
                rawurlencode($accountName)
            );
        }

        return view('shop.checkout.success', compact('order', 'vietQrUrl'));
    }
}
