<?php

namespace App\Http\Requests\Admin;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Order|null $order */
        $order = $this->route('order');
        $allowedStatuses = $order
            ? OrderService::allowedNextStatuses($order->order_status)
            : ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];

        $targetStatus = (string) $this->input('order_status', $order?->order_status ?? '');
        $carrierKeys = array_keys(Order::SHIPPING_CARRIERS);

        $carrierRules = ['nullable', 'string', Rule::in($carrierKeys)];
        if ($targetStatus === 'shipping' && ! $order?->shipping_carrier) {
            $carrierRules = ['required', 'string', Rule::in($carrierKeys)];
        }

        $reconciledRules = ['nullable'];
        if ($targetStatus === 'completed' && $order?->order_status !== 'completed') {
            $reconciledRules = ['accepted'];
        }

        return [
            'order_status' => ['required', Rule::in($allowedStatuses)],
            'payment_status' => ['required', Rule::in(['unpaid', 'paid', 'refunded'])],
            'shipping_carrier' => $carrierRules,
            'cod_reconciled' => $reconciledRules,
            'cancelled_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_status.required' => 'Vui lòng chọn trạng thái đơn hàng.',
            'order_status.in' => 'Không được phép chuyển sang trạng thái này theo quy trình đơn hàng.',
            'payment_status.required' => 'Vui lòng chọn trạng thái thanh toán.',
            'payment_status.in' => 'Trạng thái thanh toán không hợp lệ.',
            'shipping_carrier.required' => 'Vui lòng chọn đơn vị vận chuyển trước khi bàn giao giao hàng.',
            'shipping_carrier.in' => 'Đơn vị vận chuyển được chọn không hợp lệ.',
            'cod_reconciled.accepted' => 'Vui lòng xác nhận đã đối soát giao thành công và thu đủ tiền COD trước khi hoàn thành đơn.',
            'cancelled_reason.max' => 'Lý do hủy tối đa :max ký tự.',
        ];
    }

    public function attributes(): array
    {
        return [
            'order_status' => 'Trạng thái đơn hàng',
            'payment_status' => 'Trạng thái thanh toán',
            'shipping_carrier' => 'Đơn vị vận chuyển',
            'cod_reconciled' => 'Xác nhận đối soát giao hàng & COD',
            'cancelled_reason' => 'Lý do hủy đơn',
        ];
    }
}
