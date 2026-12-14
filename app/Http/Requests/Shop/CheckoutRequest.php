<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s().]{8,20}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['required', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'address_detail' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(['cod', 'bank_transfer'])],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Vui lòng nhập họ và tên người nhận.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'customer_phone.regex' => 'Số điện thoại không hợp lệ (nhập từ 8–20 chữ số).',
            'customer_email.email' => 'Địa chỉ email không hợp lệ.',
            'province.required' => 'Vui lòng chọn hoặc nhập Tỉnh / Thành phố.',
            'district.required' => 'Vui lòng chọn hoặc nhập Quận / Huyện.',
            'ward.required' => 'Vui lòng chọn hoặc nhập Phường / Xã.',
            'address_detail.required' => 'Vui lòng nhập số nhà, tên đường giao hàng.',
            'payment_method.required' => 'Vui lòng chọn phương thức thanh toán.',
            'payment_method.in' => 'Phương thức thanh toán không hợp lệ.',
            'note.max' => 'Ghi chú tối đa :max ký tự.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name' => 'Họ tên người nhận',
            'customer_phone' => 'Số điện thoại',
            'customer_email' => 'Email',
            'province' => 'Tỉnh / Thành phố',
            'district' => 'Quận / Huyện',
            'ward' => 'Phường / Xã',
            'address_detail' => 'Địa chỉ chi tiết',
            'payment_method' => 'Phương thức thanh toán',
            'note' => 'Ghi chú',
        ];
    }
}
