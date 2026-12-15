<?php

namespace App\Http\Requests\Admin;

use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Rules\NoForbiddenWords;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SneakerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = trim((string) $this->input('slug', ''));
        $rawStyleCode = trim((string) $this->input('style_code', ''));

        $payload = [
            'name' => trim((string) $this->input('name', '')),
            'slug' => $rawSlug !== '' ? Str::slug($rawSlug) : null,
            'style_code' => $rawStyleCode !== '' ? strtoupper($rawStyleCode) : '',
            'silhouette' => $this->nullableTrim('silhouette'),
            'upper_material' => $this->nullableTrim('upper_material'),
            'description' => $this->nullableTrim('description'),
            'brand_id' => $this->nullableValue('brand_id'),
            'category_id' => $this->nullableValue('category_id'),
            'sale_price' => $this->nullableValue('sale_price'),
            'release_date' => $this->nullableValue('release_date'),
            'gallery_color_id' => $this->nullableValue('gallery_color_id'),
            'gallery_caption' => $this->nullableTrim('gallery_caption'),
            'is_featured' => $this->boolean('is_featured'),
        ];

        $rawVariants = $this->input('variants');
        if (is_array($rawVariants)) {
            $normalizedVariants = [];
            foreach ($rawVariants as $key => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $normalizedVariants[$key] = [
                    'id' => ($row['id'] ?? '') !== '' ? (int) $row['id'] : null,
                    'color_id' => ($row['color_id'] ?? '') !== '' ? (int) $row['color_id'] : null,
                    'size_id' => ($row['size_id'] ?? '') !== '' ? (int) $row['size_id'] : null,
                    'sku' => strtoupper(trim((string) ($row['sku'] ?? ''))),
                    'price_override' => ($row['price_override'] ?? '') !== '' ? $row['price_override'] : null,
                    'stock' => ($row['stock'] ?? '') !== '' ? $row['stock'] : null,
                    'is_active' => array_key_exists('is_active', $row)
                        ? filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN)
                        : true,
                ];
            }

            $payload['variants'] = $normalizedVariants;
        }

        $this->merge($payload);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sneakerId = $this->currentSneakerId();

        return [
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'min:3', 'max:200', new NoForbiddenWords],
            'slug' => [
                'nullable',
                'string',
                'max:220',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('sneakers', 'slug')->ignore($sneakerId),
            ],
            'style_code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[A-Z0-9\-_\/. ]+$/',
                Rule::unique('sneakers', 'style_code')->ignore($sneakerId),
            ],
            'silhouette' => ['nullable', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['men', 'women', 'unisex', 'kids'])],
            'fit_note' => ['required', Rule::in(['true_to_size', 'runs_small', 'runs_large'])],
            'upper_material' => ['nullable', 'string', 'max:100'],
            'price' => ['required', 'integer', 'min:1000', 'max:999999999'],
            'sale_price' => ['nullable', 'integer', 'min:1000', 'max:999999999', 'lt:price'],
            'release_date' => ['nullable', 'date', 'after_or_equal:1970-01-01', 'before_or_equal:2050-12-31'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(['active', 'draft', 'out_of_stock'])],
            'is_featured' => ['boolean'],

            'thumbnail' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery' => ['nullable', 'array', 'max:8'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gallery_color_id' => ['nullable', 'integer', 'exists:colors,id'],
            'gallery_caption' => ['nullable', 'string', 'max:150'],

            'variants' => ['nullable', 'array'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.color_id' => ['required', 'integer', 'exists:colors,id'],
            'variants.*.size_id' => ['required', 'integer', 'exists:sizes,id'],
            'variants.*.sku' => ['required', 'string', 'max:64', 'regex:/^[A-Z0-9\-_.]+$/'],
            'variants.*.price_override' => ['nullable', 'integer', 'min:1000', 'max:999999999'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'variants.*.is_active' => ['boolean'],
        ];
    }

    /**
     * Kiểm tra nâng cao các ràng buộc liên dòng & trùng lặp biến thể trước khi lưu DB.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $variants = $this->input('variants', []);
                if (! is_array($variants) || $variants === []) {
                    return;
                }

                $sneakerId = $this->currentSneakerId();
                $existingIds = $sneakerId
                    ? SneakerVariant::where('sneaker_id', $sneakerId)->pluck('id')->all()
                    : [];

                $seenCombos = [];
                $seenSkus = [];
                $rowNumber = 0;

                foreach ($variants as $key => $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $rowNumber++;

                    $variantId = ! empty($row['id']) ? (int) $row['id'] : null;
                    if ($variantId !== null && ! in_array($variantId, $existingIds, true)) {
                        $validator->errors()->add(
                            "variants.{$key}.sku",
                            "Biến thể dòng #{$rowNumber} không thuộc sản phẩm đang chỉnh sửa."
                        );
                    }

                    $colorId = $row['color_id'] ?? null;
                    $sizeId = $row['size_id'] ?? null;
                    if ($colorId && $sizeId) {
                        $comboKey = "{$colorId}-{$sizeId}";
                        if (isset($seenCombos[$comboKey])) {
                            $validator->errors()->add(
                                "variants.{$key}.size_id",
                                "Biến thể dòng #{$rowNumber} trùng cặp màu sắc và kích cỡ với dòng #{$seenCombos[$comboKey]}."
                            );
                        } else {
                            $seenCombos[$comboKey] = $rowNumber;
                        }
                    }

                    $sku = strtoupper(trim((string) ($row['sku'] ?? '')));
                    if ($sku !== '') {
                        if (isset($seenSkus[$sku])) {
                            $validator->errors()->add(
                                "variants.{$key}.sku",
                                "Mã kho biến thể \"{$sku}\" ở dòng #{$rowNumber} trùng với dòng #{$seenSkus[$sku]}."
                            );
                        } else {
                            $seenSkus[$sku] = $rowNumber;

                            // Trong cùng sản phẩm đã kiểm tra trùng bằng $seenSkus; chỉ cần kiểm tra trùng với sản phẩm khác
                            $duplicateInDb = SneakerVariant::where('sku', $sku)
                                ->when($sneakerId !== null, fn ($q) => $q->where('sneaker_id', '!=', $sneakerId))
                                ->exists();

                            if ($duplicateInDb) {
                                $validator->errors()->add(
                                    "variants.{$key}.sku",
                                    "Mã kho biến thể \"{$sku}\" ở dòng #{$rowNumber} đã tồn tại."
                                );
                            }
                        }
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute không được để trống.',
            'string' => ':attribute phải là chuỗi ký tự hợp lệ.',
            'integer' => ':attribute phải là số nguyên.',
            'numeric' => ':attribute phải là chữ số.',
            'min' => ':attribute chưa đạt giá trị tối thiểu :min.',
            'max' => ':attribute vượt quá giới hạn :max.',
            'unique' => ':attribute đã tồn tại, hãy nhập giá trị khác.',
            'exists' => ':attribute không hợp lệ.',
            'in' => ':attribute không hợp lệ.',
            'date' => ':attribute phải là ngày hợp lệ.',
            'image' => ':attribute phải là tệp hình ảnh.',
            'mimes' => ':attribute chỉ chấp nhận định dạng JPG, JPEG, PNG hoặc WEBP.',
            'name.min' => 'Tên sản phẩm phải có ít nhất :min ký tự.',
            'name.max' => 'Tên sản phẩm không được vượt quá :max ký tự.',
            'slug.max' => 'Đường dẫn không được vượt quá :max ký tự.',
            'slug.regex' => 'Đường dẫn chỉ gồm chữ thường không dấu, số và dấu gạch ngang.',
            'style_code.max' => 'Mã sản phẩm không được vượt quá :max ký tự.',
            'style_code.regex' => 'Mã sản phẩm chỉ gồm chữ cái không dấu, chữ số, dấu gạch ngang, gạch dưới, dấu chấm hoặc dấu gạch chéo.',
            'price.min' => 'Giá gốc tối thiểu là :min ₫.',
            'price.max' => 'Giá gốc không được vượt quá :max ₫.',
            'sale_price.min' => 'Giá khuyến mãi tối thiểu là :min ₫.',
            'sale_price.max' => 'Giá khuyến mãi không được vượt quá :max ₫.',
            'sale_price.lt' => 'Giá khuyến mãi phải nhỏ hơn giá gốc.',
            'release_date.after_or_equal' => 'Ngày phát hành phải từ 01/01/1970 trở đi.',
            'release_date.before_or_equal' => 'Ngày phát hành không được vượt quá 31/12/2050.',
            'thumbnail.max' => 'Ảnh đại diện không được vượt quá 2MB.',
            'gallery.max' => 'Thư viện ảnh chỉ nhận tối đa :max ảnh mỗi lần tải lên.',
            'gallery.*.max' => 'Mỗi ảnh chi tiết không được vượt quá 2MB.',
            'variants.*.color_id.required' => 'Chọn màu sắc cho dòng biến thể.',
            'variants.*.size_id.required' => 'Chọn kích cỡ cho dòng biến thể.',
            'variants.*.sku.required' => 'Nhập mã kho biến thể cho dòng biến thể.',
            'variants.*.sku.max' => 'Mã kho biến thể không được vượt quá :max ký tự.',
            'variants.*.sku.regex' => 'Mã kho biến thể chỉ gồm chữ cái không dấu, chữ số, dấu gạch ngang, gạch dưới hoặc dấu chấm.',
            'variants.*.price_override.min' => 'Giá riêng biến thể tối thiểu là :min ₫.',
            'variants.*.price_override.max' => 'Giá riêng biến thể không được vượt quá :max ₫.',
            'variants.*.stock.required' => 'Nhập tồn kho cho dòng biến thể.',
            'variants.*.stock.min' => 'Tồn kho biến thể không được nhỏ hơn 0.',
            'variants.*.stock.max' => 'Tồn kho biến thể không được vượt quá :max.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'brand_id' => 'Thương hiệu',
            'category_id' => 'Danh mục',
            'name' => 'Tên sản phẩm',
            'slug' => 'Đường dẫn',
            'style_code' => 'Mã sản phẩm',
            'silhouette' => 'Dòng giày',
            'gender' => 'Giới tính',
            'fit_note' => 'Form giày',
            'upper_material' => 'Chất liệu thân giày',
            'price' => 'Giá gốc',
            'sale_price' => 'Giá khuyến mãi',
            'release_date' => 'Ngày phát hành',
            'description' => 'Mô tả',
            'status' => 'Trạng thái',
            'is_featured' => 'Sản phẩm nổi bật',
            'thumbnail' => 'Ảnh đại diện',
            'gallery' => 'Thư viện ảnh',
            'gallery.*' => 'Ảnh chi tiết',
            'gallery_color_id' => 'Màu gắn cho ảnh',
            'gallery_caption' => 'Chú thích ảnh',
            'variants' => 'Danh sách biến thể',
            'variants.*.color_id' => 'Màu sắc biến thể',
            'variants.*.size_id' => 'Kích cỡ biến thể',
            'variants.*.sku' => 'Mã kho biến thể',
            'variants.*.price_override' => 'Giá riêng biến thể',
            'variants.*.stock' => 'Tồn kho biến thể',
            'variants.*.is_active' => 'Trạng thái biến thể',
        ];
    }

    private function currentSneakerId(): ?int
    {
        $sneaker = $this->route('sneaker');

        if ($sneaker instanceof Sneaker) {
            return $sneaker->id;
        }

        return is_numeric($sneaker) ? (int) $sneaker : null;
    }

    private function nullableTrim(string $field): ?string
    {
        $value = trim((string) $this->input($field, ''));

        return $value === '' ? null : $value;
    }

    private function nullableValue(string $field): mixed
    {
        $value = $this->input($field);

        return ($value === '' || $value === null) ? null : $value;
    }
}
