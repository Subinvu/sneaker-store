<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Services\OrderService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class AccountOrderController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly OrderService $orderService) {}

    public function index(Request $request): View
    {
        $status = $request->get('status');
        $allowedFilters = ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];

        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->withCount('items')
            ->when(in_array($status, $allowedFilters, true), fn ($q) => $q->where('order_status', $status))
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('shop.orders.index', compact('orders', 'status'));
    }

    public function show(Order $order): View
    {
        $this->authorize('view', $order);
        $order->load(['items.sneaker']);

        $sneakerIds = $order->items->pluck('sneaker_id')->filter()->unique()->all();
        $reviewedSneakerIds = $sneakerIds !== []
            ? Review::where('user_id', auth()->id())
                ->whereIn('sneaker_id', $sneakerIds)
                ->pluck('sneaker_id')
                ->all()
            : [];

        $vietQrUrl = ($order->payment_method === 'bank_transfer'
            && $order->payment_status === 'unpaid'
            && $order->order_status !== 'cancelled')
            ? $order->viet_qr_url
            : null;
        $bankInfo = config('shop.bank_transfer');

        return view('shop.orders.show', compact('order', 'reviewedSneakerIds', 'vietQrUrl', 'bankInfo'));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('cancel', $order);

        $validated = $request->validate([
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'cancelled_reason.max' => 'Lý do hủy tối đa :max ký tự.',
        ]);

        try {
            $this->orderService->cancelOrder(
                $order,
                $validated['cancelled_reason'] ?? 'Khách hàng chủ động hủy đơn.'
            );
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('shop.orders.show', $order)
            ->with('ok', 'Đã hủy đơn hàng và hoàn lại tồn kho thành công.');
    }
}
