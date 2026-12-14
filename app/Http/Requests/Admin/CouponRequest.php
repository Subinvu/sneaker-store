<?php

namespace App\Http\Requests\Admin;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $discountType = (string) $this->input('discount_type', 'percent');
        $minOrderAmount = $this->input('min_order_amount');

        $this->merge([
            'code' => strtoupper(trim((string) $this->input('code', ''))),
            'discount_type' => $discountType,
            'min_order_amount' => ($minOrderAmount === null || $minOrderAmount === '') ? 0 : $minOrderAmount,
            'max_discount_amount' => $discountType === 'fixed'
                ? null
                : ($this->filled('max_discount_amount') ? $this->input('max_discount_amount') : null),
            'usage_limit' => $this->filled('usage_limit') ? $this->input('usage_limit') : null,
            'starts_at' => $this->filled('starts_at') ? $this->input('starts_at') : null,
            'expires_at' => $this->filled('expires_at') ? $this->input('expires_at') : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Coupon|null $coupon */
        $coupon = $this->route('coupon');
        $couponId = $coupon?->id;
        $discountType = (string) $this->input('discount_type', 'percent');
        $minUsageLimit = max(1, (int) ($coupon?->used_count ?? 0));

        $expiresRules = ['nullable', 'date'];
        if ($this->filled('starts_at')) {
            $expiresRules[] = 'after_or_equal:starts_at';
        }

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('coupons', 'code')->ignore($couponId),
            ],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => [
                'required',
                'integer',
                'min:1',
                $discountType === 'percent' ? 'max:100' : 'max:999999999',
            ],
            'min_order_amount' => ['required', 'integer', 'min:0', 'max:999999999'],
            'max_discount_amount' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'usage_limit' => ['nullable', 'integer', "min:{$minUsageLimit}", 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => $expiresRules,
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        /** @var Coupon|null $coupon */
        $coupon = $this->route('coupon');
        $discountType = (string) $this->input('discount_type', 'percent');
        $usedCount = (int) ($coupon?->used_count ?? 0);

        return [
            'code.required' => 'Vui lòng nhập mã giảm giá.',
            'code.max' => 'Mã giảm giá không được vượt quá :max ký tự.',
            'code.regex' => 'Mã giảm giá chỉ gồm chữ cái in hoa không dấu, số, gạch ngang (-) hoặc gạch dưới (_).',
            'code.unique' => 'Mã giảm giá này đã tồn tại trong hệ thống.',
            'discount_type.required' => 'Vui lòng chọn loại giảm giá.',
            'discount_type.in' => 'Loại giảm giá không hợp lệ.',
            'discount_value.required' => 'Vui lòng nhập giá trị giảm.',
            'discount_value.integer' => 'Giá trị giảm phải là số nguyên.',
            'discount_value.min' => 'Giá trị giảm phải lớn hơn hoặc bằng :min.',
            'discount_value.max' => $discountType === 'percent'
                ? 'Mức giảm theo phần trăm không được vượt quá 100%.'
                : 'Giá trị giảm không được vượt quá :max ₫.',
            'min_order_amount.required' => 'Vui lòng nhập giá trị đơn hàng tối thiểu.',
            'min_order_amount.integer' => 'Giá trị đơn hàng tối thiểu phải là số nguyên.',
            'min_order_amount.min' => 'Giá trị đơn hàng tối thiểu không được nhỏ hơn 0.',
            'max_discount_amount.integer' => 'Mức giảm tối đa phải là số nguyên.',
            'max_discount_amount.min' => 'Mức giảm tối đa phải lớn hơn 0.',
            'usage_limit.integer' => 'Giới hạn lượt dùng phải là số nguyên.',
            'usage_limit.min' => $usedCount > 0
                ? "Giới hạn lượt dùng không được nhỏ hơn số lượt đã sử dụng ({$usedCount})."
                : 'Giới hạn lượt dùng phải lớn hơn hoặc bằng 1.',
            'starts_at.date' => 'Thời gian bắt đầu không hợp lệ.',
            'expires_at.date' => 'Thời gian hết hạn không hợp lệ.',
            'expires_at.after_or_equal' => 'Thời gian hết hạn phải lớn hơn hoặc bằng thời gian bắt đầu.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => 'mã giảm giá',
            'discount_type' => 'loại giảm giá',
            'discount_value' => 'giá trị giảm',
            'min_order_amount' => 'đơn hàng tối thiểu',
            'max_discount_amount' => 'mức giảm tối đa',
            'usage_limit' => 'giới hạn lượt dùng',
            'starts_at' => 'thời gian bắt đầu',
            'expires_at' => 'thời gian hết hạn',
            'is_active' => 'trạng thái kích hoạt',
        ];
    }
}
