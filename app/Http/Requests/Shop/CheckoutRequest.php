<?php

namespace App\Http\Requests\Shop;

use App\Rules\VietnamPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) $this->input('customer_name', ''))) ?? '';
        $phone = VietnamPhoneNumber::normalize((string) $this->input('customer_phone', '')) ?? '';
        $rawEmail = trim((string) $this->input('customer_email', ''));
        $email = $rawEmail !== '' ? mb_strtolower($rawEmail, 'UTF-8') : null;
        $addressDetail = preg_replace('/\s+/u', ' ', trim((string) $this->input('address_detail', ''))) ?? '';
        $rawNote = trim((string) $this->input('note', ''));

        $this->merge([
            'customer_name' => $name,
            'customer_phone' => $phone,
            'customer_email' => $email,
            'address_detail' => $addressDetail,
            'note' => $rawNote !== '' ? $rawNote : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:100', "regex:/^(?=(?:.*\p{L}){2,})[\p{L}\s'.-]+$/u"],
            'customer_phone' => ['required', 'string', 'max:20', new VietnamPhoneNumber],
            'customer_email' => ['nullable', 'string', 'email:rfc,filter', 'regex:/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/', 'max:150'],
            'province' => ['required', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'ward' => ['required', 'string', 'max:100'],
            'address_detail' => ['required', 'string', 'min:5', 'max:255', 'regex:/[\p{L}\p{N}]/u'],
            'payment_method' => ['required', Rule::in(['cod'])],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Vui lòng nhập họ và tên người nhận.',
            'customer_name.min' => 'Họ và tên người nhận phải có ít nhất :min ký tự.',
            'customer_name.max' => 'Họ và tên người nhận tối đa :max ký tự.',
            'customer_name.regex' => 'Họ và tên người nhận chỉ được chứa chữ cái và khoảng trắng.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại nhận hàng.',
            'customer_email.email' => 'Địa chỉ email không hợp lệ.',
            'customer_email.regex' => 'Email phải có đầy đủ tên miền hợp lệ (VD: ten@gmail.com).',
            'customer_email.max' => 'Email tối đa :max ký tự.',
            'province.required' => 'Vui lòng chọn Tỉnh / Thành phố.',
            'ward.required' => 'Vui lòng chọn Phường / Xã / Đặc khu.',
            'address_detail.required' => 'Vui lòng nhập số nhà, tên đường giao hàng.',
            'address_detail.min' => 'Địa chỉ chi tiết phải có ít nhất :min ký tự (gồm số nhà, tên đường).',
            'address_detail.max' => 'Địa chỉ chi tiết tối đa :max ký tự.',
            'address_detail.regex' => 'Địa chỉ chi tiết phải chứa chữ cái hoặc chữ số hợp lệ.',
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
