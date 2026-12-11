<?php

namespace App\Http\Requests\Admin;

use App\Models\Brand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = trim((string) $this->input('slug', ''));

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'slug' => $rawSlug !== '' ? mb_strtolower($rawSlug) : null,
            'description' => $this->filled('description')
                ? trim((string) $this->input('description'))
                : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Brand|null $brand */
        $brand = $this->route('brand');
        $brandId = $brand?->id;

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('brands', 'name')->ignore($brandId),
            ],
            'slug' => [
                'nullable',
                'string',
                'max:120',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('brands', 'slug')->ignore($brandId),
            ],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên thương hiệu.',
            'name.max' => 'Tên thương hiệu không được vượt quá :max ký tự.',
            'name.unique' => 'Tên thương hiệu này đã tồn tại trong hệ thống.',
            'slug.max' => 'Đường dẫn (slug) không được vượt quá :max ký tự.',
            'slug.regex' => 'Đường dẫn (slug) chỉ gồm chữ thường không dấu, số và dấu gạch ngang.',
            'slug.unique' => 'Đường dẫn (slug) này đã được sử dụng.',
            'logo.image' => 'Tệp tải lên phải là hình ảnh hợp lệ.',
            'logo.mimes' => 'Logo chỉ chấp nhận định dạng JPG, JPEG, PNG hoặc WEBP.',
            'logo.max' => 'Dung lượng ảnh logo không được vượt quá 2MB.',
            'description.max' => 'Mô tả không được vượt quá :max ký tự.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'tên thương hiệu',
            'slug' => 'đường dẫn (slug)',
            'logo' => 'ảnh logo',
            'description' => 'mô tả',
        ];
    }
}
