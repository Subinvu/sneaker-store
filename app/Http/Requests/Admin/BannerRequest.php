<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $sortOrder = $this->input('sort_order');

        $this->merge([
            'title' => trim((string) $this->input('title', '')),
            'subtitle' => $this->filled('subtitle')
                ? trim((string) $this->input('subtitle'))
                : null,
            'link_url' => $this->filled('link_url')
                ? trim((string) $this->input('link_url'))
                : null,
            'button_text' => $this->filled('button_text')
                ? trim((string) $this->input('button_text'))
                : null,
            'sort_order' => ($sortOrder === null || $sortOrder === '') ? 0 : $sortOrder,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Banner|null $banner */
        $banner = $this->route('banner');
        $isUpdating = $banner !== null;

        return [
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => [
                $isUpdating ? 'nullable' : 'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'link_url' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^(\/|https?:\/\/)/i',
            ],
            'button_text' => ['nullable', 'string', 'max:50'],
            'position' => ['required', Rule::in(['hero', 'promo_bar', 'mid_section'])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Vui lòng nhập tiêu đề banner.',
            'title.max' => 'Tiêu đề banner không được vượt quá :max ký tự.',
            'subtitle.max' => 'Phụ đề không được vượt quá :max ký tự.',
            'image.required' => 'Vui lòng chọn hình ảnh cho banner.',
            'image.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'image.mimes' => 'Ảnh banner chỉ chấp nhận định dạng JPG, JPEG, PNG hoặc WEBP.',
            'image.max' => 'Dung lượng ảnh banner không được vượt quá 2MB.',
            'link_url.max' => 'Liên kết đích không được vượt quá :max ký tự.',
            'link_url.regex' => 'Liên kết đích phải bắt đầu bằng "/" (đường dẫn nội bộ) hoặc "http://" / "https://".',
            'button_text.max' => 'Nội dung nút bấm không được vượt quá :max ký tự.',
            'position.required' => 'Vui lòng chọn vị trí hiển thị banner.',
            'position.in' => 'Vị trí hiển thị banner không hợp lệ.',
            'sort_order.required' => 'Vui lòng nhập thứ tự sắp xếp.',
            'sort_order.integer' => 'Thứ tự sắp xếp phải là số nguyên.',
            'sort_order.min' => 'Thứ tự sắp xếp không được nhỏ hơn 0.',
            'sort_order.max' => 'Thứ tự sắp xếp không được vượt quá :max.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'tiêu đề banner',
            'subtitle' => 'phụ đề',
            'image' => 'ảnh banner',
            'link_url' => 'liên kết đích',
            'button_text' => 'nội dung nút bấm',
            'position' => 'vị trí hiển thị',
            'sort_order' => 'thứ tự hiển thị',
            'is_active' => 'trạng thái hiển thị',
        ];
    }
}
