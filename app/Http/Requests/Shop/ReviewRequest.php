<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'fit_feedback' => ['nullable', 'in:runs_small,true_to_size,runs_large'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Vui lòng chọn số sao đánh giá từ 1 đến 5.',
            'rating.integer' => 'Số sao đánh giá phải là số nguyên.',
            'rating.min' => 'Số sao đánh giá tối thiểu là 1 sao.',
            'rating.max' => 'Số sao đánh giá tối đa là 5 sao.',
            'fit_feedback.in' => 'Cảm nhận form giày không hợp lệ.',
            'comment.string' => 'Nội dung nhận xét phải là văn bản hợp lệ.',
            'comment.max' => 'Nội dung nhận xét không được vượt quá :max ký tự.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'rating' => 'số sao đánh giá',
            'fit_feedback' => 'cảm nhận form giày',
            'comment' => 'nhận xét',
        ];
    }
}
