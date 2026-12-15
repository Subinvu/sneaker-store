<?php

namespace App\Services;

use App\Models\Order;
use InvalidArgumentException;

class ShippingCarrierService
{
    /**
     * Tạo vận đơn và cấp mã vận đơn duy nhất theo đơn vị vận chuyển đã chọn.
     * Kiến trúc Adapter: khi kết nối API đối tác thật (GHN/GHTK/VTP), chỉ cần thay phần gọi HTTP tại đây.
     */
    public function createShipment(Order $order, string $carrier): string
    {
        if (! array_key_exists($carrier, Order::SHIPPING_CARRIERS)) {
            throw new InvalidArgumentException('Đơn vị vận chuyển không hợp lệ.');
        }

        if ($order->tracking_code) {
            return $order->tracking_code;
        }

        $prefix = Order::SHIPPING_CARRIERS[$carrier]['prefix'];
        $datePart = now()->format('Ymd');
        $seq = Order::whereNotNull('tracking_code')
            ->where('tracking_code', 'like', "{$prefix}-{$datePart}-%")
            ->count() + 1;

        do {
            $code = sprintf('%s-%s-%04d', $prefix, $datePart, $seq);
            $seq++;
        } while (Order::where('tracking_code', $code)->exists());

        return $code;
    }
}
