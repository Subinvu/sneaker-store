<?php

namespace App\Http\Requests\Admin;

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
        $order = $this->route('order');
        $allowedStatuses = $order
            ? OrderService::allowedNextStatuses($order->order_status)
            : ['pending', 'confirmed', 'shipping', 'completed', 'cancelled'];

        return [
            'order_status' => ['required', Rule::in($allowedStatuses)],
            'payment_status' => ['required', Rule::in(['unpaid', 'paid', 'refunded'])],
            'tracking_code' => ['nullable', 'string', 'max:64'],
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
            'tracking_code.max' => 'Mã vận đơn tối đa :max ký tự.',
            'cancelled_reason.max' => 'Lý do hủy tối đa :max ký tự.',
        ];
    }

    public function attributes(): array
    {
        return [
            'order_status' => 'Trạng thái đơn hàng',
            'payment_status' => 'Trạng thái thanh toán',
            'tracking_code' => 'Mã vận đơn',
            'cancelled_reason' => 'Lý do hủy đơn',
        ];
    }
}
