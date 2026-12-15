<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class ShippingWebhookController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function handle(Request $request): JsonResponse
    {
        $expectedSecret = (string) config('services.shipping.webhook_secret', '');
        $providedSecret = (string) $request->header('X-Shipping-Webhook-Secret', '');

        if ($expectedSecret === '' || $providedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json([
                'ok' => false,
                'message' => 'Chữ ký xác thực webhook không hợp lệ.',
            ], 401);
        }

        $validated = $request->validate([
            'tracking_code' => ['required', 'string', 'max:64'],
            'event' => ['required', Rule::in(['delivered', 'delivery_failed'])],
        ], [
            'tracking_code.required' => 'Thiếu mã vận đơn (tracking_code).',
            'event.required' => 'Thiếu sự kiện trạng thái giao hàng (event).',
            'event.in' => 'Sự kiện vận chuyển không được hỗ trợ.',
        ]);

        if ($validated['event'] === 'delivery_failed') {
            $order = Order::where('tracking_code', trim($validated['tracking_code']))->first();
            if (! $order) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Không tìm thấy đơn hàng khớp với mã vận đơn.',
                ], 404);
            }

            return response()->json([
                'ok' => true,
                'order_code' => $order->order_code,
                'tracking_code' => $order->tracking_code,
                'order_status' => $order->order_status,
                'message' => 'Đã ghi nhận thông báo giao không thành công; đơn hàng giữ ở trạng thái Đang giao để hẹn giao lại.',
            ]);
        }

        try {
            $result = $this->orderService->completeByCarrierWebhook($validated['tracking_code']);
        } catch (RuntimeException $e) {
            $status = str_contains($e->getMessage(), 'Không tìm thấy') ? 404 : 422;

            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], $status);
        }

        /** @var Order $order */
        $order = $result['order'];

        return response()->json([
            'ok' => true,
            'already_completed' => $result['already_completed'],
            'order_code' => $order->order_code,
            'tracking_code' => $order->tracking_code,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'completed_at' => $order->completed_at?->toIso8601String(),
            'completion_source' => $order->completion_source,
            'message' => $result['already_completed']
                ? "Đơn hàng {$order->order_code} đã hoàn thành trước đó."
                : "Đã tự động chốt hoàn thành & thanh toán cho đơn {$order->order_code}.",
        ]);
    }
}
