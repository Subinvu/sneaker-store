<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\VietnamPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) $this->input('name', ''))) ?? '';
        $email = mb_strtolower(trim((string) $this->input('email', '')), 'UTF-8');
        $rawAddress = preg_replace('/\s+/u', ' ', trim((string) $this->input('address', ''))) ?? '';

        $payload = [
            'name' => $name,
            'email' => $email,
        ];

        if ($this->has('phone')) {
            $payload['phone'] = VietnamPhoneNumber::normalize((string) $this->input('phone', ''));
        }

        if ($this->has('address')) {
            $payload['address'] = $rawAddress !== '' ? $rawAddress : null;
        }

        $this->merge($payload);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100', "regex:/^(?=(?:.*\p{L}){2,})[\p{L}\s'.-]+$/u"],
            'email' => [
                'required',
                'string',
                'email:rfc,filter',
                'regex:/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/',
                'max:150',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['nullable', 'string', 'max:20', new VietnamPhoneNumber],
            'address' => ['nullable', 'string', 'min:5', 'max:255', 'regex:/[\p{L}\p{N}]/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Họ và tên không được để trống.',
            'name.min' => 'Họ và tên phải có ít nhất :min ký tự.',
            'name.max' => 'Họ và tên tối đa :max ký tự.',
            'name.regex' => 'Họ và tên chỉ được chứa chữ cái và khoảng trắng.',
            'email.required' => 'Email không được để trống.',
            'email.email' => 'Định dạng email không hợp lệ.',
            'email.regex' => 'Email phải có đầy đủ tên miền hợp lệ (VD: ten@gmail.com).',
            'email.max' => 'Email tối đa :max ký tự.',
            'email.unique' => 'Email này đã được tài khoản khác sử dụng.',
            'address.min' => 'Địa chỉ liên hệ phải có ít nhất :min ký tự.',
            'address.max' => 'Địa chỉ tối đa :max ký tự.',
            'address.regex' => 'Địa chỉ liên hệ phải chứa chữ cái hoặc chữ số hợp lệ.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Họ và tên',
            'email' => 'Email',
            'phone' => 'Số điện thoại',
            'address' => 'Địa chỉ',
        ];
    }
}
