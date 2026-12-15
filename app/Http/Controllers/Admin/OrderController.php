<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderUpdateRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $kw = trim((string) $request->get('kw', ''));
        $orderStatus = $request->get('order_status');
        $paymentStatus = $request->get('payment_status');
        $from = $request->get('from');
        $to = $request->get('to');

        $escapedKw = addcslashes($kw, '%_\\');

        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when($kw !== '', function ($q) use ($escapedKw) {
                $q->where(function ($sub) use ($escapedKw) {
                    $sub->where('order_code', 'like', "%{$escapedKw}%")
                        ->orWhere('customer_name', 'like', "%{$escapedKw}%")
                        ->orWhere('customer_phone', 'like', "%{$escapedKw}%")
                        ->orWhere('customer_email', 'like', "%{$escapedKw}%");
                });
            })
            ->when(in_array($orderStatus, ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'], true), fn ($q) => $q->where('order_status', $orderStatus))
            ->when(in_array($paymentStatus, ['unpaid', 'paid', 'refunded'], true), fn ($q) => $q->where('payment_status', $paymentStatus))
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.orders.index', compact('orders', 'kw', 'orderStatus', 'paymentStatus', 'from', 'to'));
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'coupon', 'items']);
        $allowedStatuses = OrderService::allowedNextStatuses($order->order_status);
        $shippingCarriers = Order::SHIPPING_CARRIERS;

        return view('admin.orders.show', compact('order', 'allowedStatuses', 'shippingCarriers'));
    }

    public function update(OrderUpdateRequest $request, Order $order): RedirectResponse
    {
        try {
            $this->orderService->updateByAdmin($order, $request->validated());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('ok', "Đã cập nhật đơn hàng {$order->order_code} thành công.");
    }
}
