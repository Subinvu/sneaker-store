@php
    $isEdit = $sneaker->exists;
    $oldVariants = old('variants');

    if (session()->hasOldInput()) {
        $variantRows = is_array($oldVariants) ? $oldVariants : [];
    } elseif ($isEdit && $sneaker->variants->isNotEmpty()) {
        $variantRows = $sneaker->variants->map(fn ($v) => [
            'id' => $v->id,
            'color_id' => $v->color_id,
            'size_id' => $v->size_id,
            'sku' => $v->sku,
            'price_override' => $v->price_override !== null ? (int) $v->price_override : '',
            'stock' => (int) $v->stock,
            'is_active' => $v->is_active ? '1' : '0',
        ])->all();
    } elseif (! $isEdit) {
        $variantRows = [
            [
                'id' => '',
                'color_id' => '',
                'size_id' => '',
                'sku' => '',
                'price_override' => '',
                'stock' => 10,
                'is_active' => '1',
            ],
        ];
    } else {
        $variantRows = [];
    }

    $numericKeys = array_filter(array_keys($variantRows), 'is_numeric');
    $nextVariantIndex = $numericKeys !== [] ? ((int) max($numericKeys)) + 1 : 0;
@endphp

@if($errors->any())
    <div class="alert alert-danger border-0 rounded-3 shadow-sm small mb-4">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i> Vui lòng kiểm tra lại các thông tin sau:</div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    {{-- CỘT TRÁI: Thông tin cơ bản, Biến thể & Gallery --}}
    <div class="col-lg-8">
        {{-- 1. Thông tin sản phẩm --}}
        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">1. Thông tin sản phẩm</div>

            <x-input name="name"
                     label="Tên sản phẩm Sneaker"
                     :value="$sneaker->name"
                     :required="true"
                     placeholder="VD: Nike Air Force 1 '07 Triple White" />

            <div class="row g-3 mb-3">
                <div class="col-md-5">
                    <label class="form-label fw-medium small text-dark mb-1">
                        Mã sản phẩm (Style Code)
                    </label>
                    <input type="text"
                           id="style_code_preview"
                           value="{{ $isEdit ? $sneaker->style_code : 'Hệ thống tự động sinh khi lưu' }}"
                           class="form-control bg-light font-monospace text-muted"
                           readonly
                           disabled>
                    <div class="form-text">Tự sinh duy nhất theo hãng và năm (không nhập tay).</div>
                </div>
                <div class="col-md-7">
                    <label class="form-label fw-medium small text-dark mb-1">
                        Đường dẫn (Slug)
                    </label>
                    <input type="text"
                           value="{{ $isEdit ? $sneaker->slug : 'Tự động tạo từ tên sản phẩm' }}"
                           class="form-control bg-light font-monospace text-muted"
                           readonly
                           disabled>
                    <div class="form-text">Tự động chuẩn hóa không dấu, duy nhất trên toàn hệ thống.</div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <x-input name="silhouette"
                             label="Dòng giày (Silhouette)"
                             :value="$sneaker->silhouette"
                             placeholder="VD: Air Force 1, Dunk Low, Samba" />
                </div>
                <div class="col-md-6">
                    <x-input name="upper_material"
                             label="Chất liệu thân giày"
                             :value="$sneaker->upper_material"
                             placeholder="VD: Da thật cao cấp, Vải lưới Mesh..." />
                </div>
            </div>

            <div class="mb-0">
                <label for="description" class="form-label fw-medium small text-dark mb-1">Mô tả chi tiết</label>
                <textarea id="description"
                          name="description"
                          rows="4"
                          class="form-control @error('description') is-invalid @enderror"
                          placeholder="Giới thiệu thiết kế, chất liệu, công nghệ đệm và gợi ý phối đồ...">{{ old('description', $sneaker->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- 2. Quản lý Biến thể (Màu × Size × SKU × Tồn kho) --}}
        <div class="admin-card p-3 p-md-4 mb-4" id="variants-section">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <div class="sh-eyebrow">
                        2. Biến thể sản phẩm
                        (<span id="variants-count-badge">{{ count($variantRows) }}</span> dòng)
                    </div>
                    <div class="small text-muted">
                        Mỗi biến thể đại diện cho 1 cặp Màu × Size duy nhất kèm mã SKU và số lượng tồn kho riêng.
                    </div>
                </div>
                <button type="button" id="add-variant-btn" class="btn btn-sm btn-sh-primary">
                    <i class="bi bi-plus-lg me-1"></i> Thêm biến thể
                </button>
            </div>

            @error('variants')
                <div class="alert alert-danger py-2 small mb-3">{{ $message }}</div>
            @enderror

            <div class="table-responsive border rounded-3">
                <table class="table admin-table mb-0 align-top">
                    <thead>
                        <tr>
                            <th style="min-width: 155px;">Màu sắc <span class="text-danger">*</span></th>
                            <th style="min-width: 110px;">Size <span class="text-danger">*</span></th>
                            <th style="min-width: 175px;">Mã SKU (Tự sinh)</th>
                            <th style="min-width: 125px;">Giá riêng (₫)</th>
                            <th style="min-width: 95px;">Tồn kho <span class="text-danger">*</span></th>
                            <th class="text-center" style="width: 72px;">Mở bán</th>
                            <th class="text-center" style="width: 52px;">Xóa</th>
                        </tr>
                    </thead>
                    <tbody id="variants-tbody">
                        @foreach($variantRows as $idx => $row)
                            @php
                                $rowActive = array_key_exists('is_active', $row)
                                    ? filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN)
                                    : true;
                            @endphp
                            <tr class="variant-row">
                                <td>
                                    <input type="hidden" name="variants[{{ $idx }}][id]" value="{{ $row['id'] ?? '' }}">
                                    <select name="variants[{{ $idx }}][color_id]"
                                            class="form-select form-select-sm variant-color @error("variants.{$idx}.color_id") is-invalid @enderror">
                                        <option value="">-- Chọn màu --</option>
                                        @foreach($colors as $color)
                                            @php
                                                $colorCode = strtoupper(substr(str_replace('-', '', $color->slug), 0, 3));
                                            @endphp
                                            <option value="{{ $color->id }}"
                                                    data-code="{{ $colorCode }}"
                                                    @selected((string) ($row['color_id'] ?? '') === (string) $color->id)>
                                                {{ $color->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error("variants.{$idx}.color_id")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </td>

                                <td>
                                    <select name="variants[{{ $idx }}][size_id]"
                                            class="form-select form-select-sm variant-size @error("variants.{$idx}.size_id") is-invalid @enderror">
                                        <option value="">-- Size --</option>
                                        @foreach($sizes as $size)
                                            <option value="{{ $size->id }}"
                                                    data-eu="{{ $size->eu_size }}"
                                                    @selected((string) ($row['size_id'] ?? '') === (string) $size->id)>
                                                EU {{ $size->eu_size }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error("variants.{$idx}.size_id")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </td>

                                <td>
                                    <input type="text"
                                           value="{{ $row['sku'] ?? '' }}"
                                           class="form-control form-control-sm bg-light font-monospace text-muted variant-sku-preview"
                                           placeholder="Tự sinh theo Màu + Size"
                                           readonly
                                           disabled>
                                </td>

                                <td>
                                    <input type="number"
                                           name="variants[{{ $idx }}][price_override]"
                                           value="{{ $row['price_override'] ?? '' }}"
                                           min="1000"
                                           step="1000"
                                           class="form-control form-control-sm @error("variants.{$idx}.price_override") is-invalid @enderror"
                                           placeholder="Theo giá cha">
                                    @error("variants.{$idx}.price_override")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </td>

                                <td>
                                    <input type="number"
                                           name="variants[{{ $idx }}][stock]"
                                           value="{{ $row['stock'] ?? 0 }}"
                                           min="0"
                                           class="form-control form-control-sm @error("variants.{$idx}.stock") is-invalid @enderror">
                                    @error("variants.{$idx}.stock")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </td>

                                <td class="text-center pt-2">
                                    <input type="hidden" name="variants[{{ $idx }}][is_active]" value="0">
                                    <div class="form-check form-switch d-inline-flex justify-content-center mb-0">
                                        <input type="checkbox"
                                               name="variants[{{ $idx }}][is_active]"
                                               value="1"
                                               class="form-check-input"
                                               @checked($rowActive)>
                                    </div>
                                </td>

                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger py-1 px-2 btn-remove-variant"
                                            title="Xóa dòng biến thể">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="variants-empty-hint" class="text-muted small text-center py-3 {{ count($variantRows) > 0 ? 'd-none' : '' }}">
                Chưa có dòng biến thể nào. Bấm <strong>"+ Thêm biến thể"</strong> để thêm Màu × Size × Tồn kho.
            </div>
        </div>

        {{-- 3. Thư viện ảnh Gallery --}}
        <div class="admin-card p-3 p-md-4 mb-4 mb-lg-0" id="gallery-section">
            <div class="sh-eyebrow mb-3">3. Thư viện ảnh chi tiết (Gallery)</div>

            @if($isEdit && $sneaker->images->isNotEmpty())
                <div class="mb-3">
                    <div class="small fw-medium text-dark mb-2">
                        Ảnh Gallery hiện có ({{ $sneaker->images->count() }} ảnh)
                    </div>
                    <div class="row g-2">
                        @foreach($sneaker->images as $img)
                            <div class="col-6 col-sm-4 col-md-3">
                                <div class="border rounded-3 overflow-hidden bg-white h-100 d-flex flex-column">
                                    <div class="position-relative" style="aspect-ratio: 4 / 3; background-color: #f5f5f5;">
                                        <img src="{{ $img->image_url }}"
                                             alt="{{ $img->caption ?? $sneaker->name }}"
                                             class="w-100 h-100 object-fit-cover"
                                             loading="lazy">
                                        <button type="button"
                                                class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 py-0 px-1 js-delete-gallery-btn"
                                                data-delete-url="{{ route('admin.sneakers.images.destroy', [$sneaker, $img]) }}"
                                                title="Xóa ảnh này">
                                            <i class="bi bi-trash" style="font-size: 0.78rem;"></i>
                                        </button>
                                    </div>
                                    <div class="p-1 px-2 small text-muted text-truncate" style="font-size: 0.72rem;">
                                        @if($img->color)
                                            <span class="sh-swatch-dot me-1 align-middle"
                                                  style="width: 9px; height: 9px; background-color: {{ $img->color->hex_code ?? '#d1d5db' }};"></span>
                                            {{ $img->color->name }}
                                        @elseif($img->caption)
                                            {{ $img->caption }}
                                        @else
                                            Thứ tự #{{ $img->sort_order }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <hr class="my-3">
            @endif

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="gallery_color_id" class="form-label fw-medium small text-dark mb-1">
                        Gắn màu cho ảnh mới tải lên (tùy chọn)
                    </label>
                    <select id="gallery_color_id"
                            name="gallery_color_id"
                            class="form-select form-select-sm @error('gallery_color_id') is-invalid @enderror">
                        <option value="">-- Chung cho mọi màu --</option>
                        @foreach($colors as $color)
                            <option value="{{ $color->id }}" @selected((string) old('gallery_color_id') === (string) $color->id)>
                                {{ $color->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('gallery_color_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="gallery_caption" class="form-label fw-medium small text-dark mb-1">
                        Chú thích ảnh mới (tùy chọn)
                    </label>
                    <input type="text"
                           id="gallery_caption"
                           name="gallery_caption"
                           value="{{ old('gallery_caption') }}"
                           class="form-control form-control-sm @error('gallery_caption') is-invalid @enderror"
                           placeholder="VD: Góc nghiêng, Chi tiết đế giày...">
                    @error('gallery_caption')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-2">
                <label for="gallery-input" class="form-label fw-medium small text-dark mb-1">
                    Tải thêm nhiều ảnh Gallery (tối đa 8 ảnh / lần, JPG/PNG/WEBP ≤ 2MB)
                </label>
                <input type="file"
                       id="gallery-input"
                       name="gallery[]"
                       multiple
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       class="form-control form-control-sm @if($errors->has('gallery') || $errors->has('gallery.*')) is-invalid @endif">
                @error('gallery')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
                @foreach($errors->get('gallery.*') as $messages)
                    @foreach($messages as $msg)
                        <div class="invalid-feedback d-block">{{ $msg }}</div>
                    @endforeach
                @endforeach
            </div>

            <div id="gallery-preview-grid" class="row g-2 mt-2 d-none"></div>
        </div>
    </div>

    {{-- CỘT PHẢI: Ảnh đại diện, Phân loại, Giá & Trạng thái --}}
    <div class="col-lg-4">
        {{-- Ảnh đại diện Thumbnail --}}
        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">Ảnh đại diện (Thumbnail)</div>

            <div class="rounded-3 border overflow-hidden mb-3 position-relative"
                 style="background-color: #f5f5f5; aspect-ratio: 4 / 3;">
                <img id="thumbnail-preview-img"
                     src="{{ $sneaker->thumb_url }}"
                     alt="Xem trước ảnh đại diện"
                     class="w-100 h-100 object-fit-cover">
            </div>

            <label for="thumbnail-input" class="form-label fw-medium small text-dark mb-1">
                {{ $isEdit ? 'Chọn ảnh mới để thay thế' : 'Chọn ảnh đại diện' }}
            </label>
            <input type="file"
                   id="thumbnail-input"
                   name="thumbnail"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   class="form-control form-control-sm @error('thumbnail') is-invalid @enderror">
            <div id="thumbnail-file-meta" class="form-text">
                Định dạng JPG, JPEG, PNG, WEBP. Dung lượng tối đa 2MB. Nếu bỏ trống nhưng có tải ảnh Gallery bên trái, hệ thống tự chọn ảnh Gallery đầu tiên làm ảnh đại diện.
            </div>
            @error('thumbnail')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        {{-- Giá bán --}}
        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">Định giá sản phẩm</div>

            <x-input name="price"
                     type="number"
                     label="Giá gốc (VNĐ)"
                     :value="$sneaker->price !== null ? (int) $sneaker->price : ''"
                     :required="true"
                     min="1000"
                     step="1000"
                     placeholder="VD: 2990000" />

            <x-input name="sale_price"
                     type="number"
                     label="Giá khuyến mãi (VNĐ)"
                     :value="$sneaker->sale_price !== null ? (int) $sneaker->sale_price : ''"
                     min="1000"
                     step="1000"
                     placeholder="Để trống nếu không giảm giá"
                     help="Nếu nhập, giá khuyến mãi bắt buộc phải nhỏ hơn giá gốc." />
        </div>

        {{-- Phân loại & Trạng thái --}}
        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">Phân loại & Hiển thị</div>

            <div class="mb-3">
                <label for="brand_id" class="form-label fw-medium small text-dark mb-1">Thương hiệu</label>
                <select id="brand_id"
                        name="brand_id"
                        class="form-select @error('brand_id') is-invalid @enderror">
                    <option value="">-- Chưa chọn thương hiệu --</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((string) old('brand_id', $sneaker->brand_id) === (string) $brand->id)>
                            {{ $brand->name }}
                        </option>
                    @endforeach
                </select>
                @error('brand_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="category_id" class="form-label fw-medium small text-dark mb-1">Danh mục</label>
                <select id="category_id"
                        name="category_id"
                        class="form-select @error('category_id') is-invalid @enderror">
                    <option value="">-- Chưa chọn danh mục --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $sneaker->category_id) === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="gender" class="form-label fw-medium small text-dark mb-1">
                    Giới tính <span class="text-danger">*</span>
                </label>
                <select id="gender"
                        name="gender"
                        class="form-select @error('gender') is-invalid @enderror">
                    <option value="unisex" @selected(old('gender', $sneaker->gender) === 'unisex')>Unisex</option>
                    <option value="men" @selected(old('gender', $sneaker->gender) === 'men')>Nam</option>
                    <option value="women" @selected(old('gender', $sneaker->gender) === 'women')>Nữ</option>
                    <option value="kids" @selected(old('gender', $sneaker->gender) === 'kids')>Trẻ em</option>
                </select>
                @error('gender')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="fit_note" class="form-label fw-medium small text-dark mb-1">
                    Tư vấn form giày <span class="text-danger">*</span>
                </label>
                <select id="fit_note"
                        name="fit_note"
                        class="form-select @error('fit_note') is-invalid @enderror">
                    <option value="true_to_size" @selected(old('fit_note', $sneaker->fit_note) === 'true_to_size')>
                        Chuẩn size (True to size)
                    </option>
                    <option value="runs_small" @selected(old('fit_note', $sneaker->fit_note) === 'runs_small')>
                        Form ôm / nhỏ (Nên tăng 0.5 size)
                    </option>
                    <option value="runs_large" @selected(old('fit_note', $sneaker->fit_note) === 'runs_large')>
                        Form rộng (Nên lùi 0.5 size)
                    </option>
                </select>
                @error('fit_note')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <x-input name="release_date"
                     type="date"
                     label="Ngày phát hành"
                     :value="$sneaker->release_date?->format('Y-m-d')" />

            <div class="mb-3">
                <label for="status" class="form-label fw-medium small text-dark mb-1">
                    Trạng thái bán <span class="text-danger">*</span>
                </label>
                <select id="status"
                        name="status"
                        class="form-select @error('status') is-invalid @enderror">
                    <option value="active" @selected(old('status', $sneaker->status) === 'active')>Đang bán</option>
                    <option value="draft" @selected(old('status', $sneaker->status) === 'draft')>Bản nháp</option>
                    <option value="out_of_stock" @selected(old('status', $sneaker->status) === 'out_of_stock')>Hết hàng</option>
                </select>
                @error('status')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-check form-switch mb-0">
                <input type="hidden" name="is_featured" value="0">
                <input type="checkbox"
                       id="is_featured"
                       name="is_featured"
                       value="1"
                       class="form-check-input"
                       @checked(old('is_featured', $sneaker->is_featured))>
                <label class="form-check-label small fw-medium text-dark" for="is_featured">
                    Hiển thị ở mục Sản phẩm nổi bật
                </label>
            </div>
        </div>

        {{-- Thanh nút Lưu --}}
        <div class="admin-card p-3 d-grid gap-2">
            <button type="submit" class="btn btn-sh-primary">
                <i class="bi bi-check2-circle me-1"></i>
                {{ $isEdit ? 'Lưu thay đổi sản phẩm' : 'Tạo sản phẩm Sneaker' }}
            </button>
            <a href="{{ route('admin.sneakers.index') }}" class="btn btn-sh-outline">
                Hủy & quay lại danh sách
            </a>
        </div>
    </div>
</div>

{{-- Template JS cho dòng biến thể động --}}
<template id="variant-row-template">
    <tr class="variant-row">
        <td>
            <input type="hidden" name="variants[__INDEX__][id]" value="">
            <select name="variants[__INDEX__][color_id]" class="form-select form-select-sm variant-color">
                <option value="">-- Chọn màu --</option>
                @foreach($colors as $color)
                    @php
                        $colorCode = strtoupper(substr(str_replace('-', '', $color->slug), 0, 3));
                    @endphp
                    <option value="{{ $color->id }}" data-code="{{ $colorCode }}">{{ $color->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="variants[__INDEX__][size_id]" class="form-select form-select-sm variant-size">
                <option value="">-- Size --</option>
                @foreach($sizes as $size)
                    <option value="{{ $size->id }}" data-eu="{{ $size->eu_size }}">EU {{ $size->eu_size }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="text"
                   value=""
                   class="form-control form-control-sm bg-light font-monospace text-muted variant-sku-preview"
                   placeholder="Tự sinh theo Màu + Size"
                   readonly
                   disabled>
        </td>
        <td>
            <input type="number"
                   name="variants[__INDEX__][price_override]"
                   value=""
                   min="1000"
                   step="1000"
                   class="form-control form-control-sm"
                   placeholder="Theo giá cha">
        </td>
        <td>
            <input type="number"
                   name="variants[__INDEX__][stock]"
                   value="10"
                   min="0"
                   class="form-control form-control-sm">
        </td>
        <td class="text-center pt-2">
            <input type="hidden" name="variants[__INDEX__][is_active]" value="0">
            <div class="form-check form-switch d-inline-flex justify-content-center mb-0">
                <input type="checkbox"
                       name="variants[__INDEX__][is_active]"
                       value="1"
                       class="form-check-input"
                       checked>
            </div>
        </td>
        <td class="text-center">
            <button type="button"
                    class="btn btn-sm btn-outline-danger py-1 px-2 btn-remove-variant"
                    title="Xóa dòng biến thể">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Preview ảnh đại diện (Thumbnail) ngay khi chọn file
    const thumbInput = document.getElementById('thumbnail-input');
    const thumbPreview = document.getElementById('thumbnail-preview-img');
    const thumbMeta = document.getElementById('thumbnail-file-meta');
    const defaultThumbSrc = thumbPreview ? thumbPreview.getAttribute('src') : '';

    if (thumbInput && thumbPreview) {
        thumbInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                thumbPreview.src = defaultThumbSrc;
                if (thumbMeta) {
                    thumbMeta.className = 'form-text';
                    thumbMeta.textContent = 'Định dạng JPG, JPEG, PNG, WEBP. Dung lượng tối đa 2MB.';
                }
                return;
            }

            const sizeKb = Math.round(file.size / 1024);
            if (file.type && file.type.startsWith('image/')) {
                thumbPreview.src = URL.createObjectURL(file);
            }

            if (thumbMeta) {
                const isTooLarge = file.size > 2 * 1024 * 1024;
                const isNotImage = !file.type || !file.type.startsWith('image/');
                thumbMeta.className = (isTooLarge || isNotImage) ? 'form-text text-danger fw-medium' : 'form-text text-success';
                thumbMeta.textContent = file.name + ' (' + sizeKb + ' KB)'
                    + (isNotImage ? ' — Cảnh báo: tệp không phải ảnh hợp lệ!' : '')
                    + (isTooLarge ? ' — Cảnh báo: vượt quá giới hạn 2MB!' : '');
            }
        });
    }

    // 2. Preview nhiều ảnh Gallery trước khi tải lên
    const galleryInput = document.getElementById('gallery-input');
    const galleryGrid = document.getElementById('gallery-preview-grid');

    if (galleryInput && galleryGrid) {
        galleryInput.addEventListener('change', function () {
            galleryGrid.replaceChildren();
            const files = Array.from(this.files || []);
            if (files.length === 0) {
                galleryGrid.classList.add('d-none');
                return;
            }

            galleryGrid.classList.remove('d-none');
            files.forEach(function (file) {
                const col = document.createElement('div');
                col.className = 'col-6 col-sm-4 col-md-3';

                const card = document.createElement('div');
                card.className = 'border rounded-3 overflow-hidden bg-white h-100';

                const box = document.createElement('div');
                box.style.aspectRatio = '4 / 3';
                box.style.backgroundColor = '#f5f5f5';
                box.className = 'd-flex align-items-center justify-content-center overflow-hidden';

                if (file.type && file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = file.name;
                    img.className = 'w-100 h-100 object-fit-cover';
                    box.appendChild(img);
                } else {
                    const icon = document.createElement('i');
                    icon.className = 'bi bi-file-earmark-excel text-danger fs-3';
                    box.appendChild(icon);
                }

                const caption = document.createElement('div');
                const sizeKb = Math.round(file.size / 1024);
                const invalid = file.size > 2 * 1024 * 1024 || !file.type || !file.type.startsWith('image/');
                caption.className = 'p-1 px-2 text-truncate ' + (invalid ? 'text-danger fw-medium' : 'text-muted');
                caption.style.fontSize = '0.72rem';
                caption.textContent = file.name + ' (' + sizeKb + ' KB)';

                card.appendChild(box);
                card.appendChild(caption);
                col.appendChild(card);
                galleryGrid.appendChild(col);
            });
        });
    }

    // 3. Thêm / Xóa dòng biến thể động & Xem trước mã SKU tự sinh
    const tbody = document.getElementById('variants-tbody');
    const template = document.getElementById('variant-row-template');
    const addBtn = document.getElementById('add-variant-btn');
    const emptyHint = document.getElementById('variants-empty-hint');
    const countBadge = document.getElementById('variants-count-badge');
    const existingStyleCode = @json($isEdit ? $sneaker->style_code : 'AUTO');
    let nextIndex = {{ $nextVariantIndex }};

    function updateRowSkuPreview(row) {
        const colorSelect = row.querySelector('.variant-color');
        const sizeSelect = row.querySelector('.variant-size');
        const skuPreview = row.querySelector('.variant-sku-preview');
        if (!skuPreview) return;

        const colorOpt = colorSelect && colorSelect.selectedOptions[0];
        const sizeOpt = sizeSelect && sizeSelect.selectedOptions[0];
        const colorCode = (colorOpt && colorOpt.dataset.code) ? colorOpt.dataset.code : '';
        const euSize = (sizeOpt && sizeOpt.dataset.eu) ? sizeOpt.dataset.eu : '';

        if (colorCode && euSize) {
            skuPreview.value = existingStyleCode + '-' + colorCode + '-' + euSize;
        } else {
            skuPreview.value = '';
        }
    }

    function refreshVariantMeta() {
        const count = tbody ? tbody.querySelectorAll('tr.variant-row').length : 0;
        if (countBadge) {
            countBadge.textContent = String(count);
        }
        if (emptyHint) {
            emptyHint.classList.toggle('d-none', count > 0);
        }
    }

    if (addBtn && tbody && template) {
        addBtn.addEventListener('click', function () {
            const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
            nextIndex++;
            tbody.insertAdjacentHTML('beforeend', html);
            refreshVariantMeta();
        });

        tbody.addEventListener('click', function (event) {
            const removeBtn = event.target.closest('.btn-remove-variant');
            if (removeBtn) {
                const row = removeBtn.closest('tr.variant-row');
                if (row) {
                    row.remove();
                    refreshVariantMeta();
                }
            }
        });

        tbody.addEventListener('change', function (event) {
            if (event.target.matches('.variant-color, .variant-size')) {
                const row = event.target.closest('tr.variant-row');
                if (row) updateRowSkuPreview(row);
            }
        });
    }

    // 4. Xóa lẻ ảnh Gallery thông qua form ẩn nằm ngoài form chính (không lồng <form>)
    const deleteGalleryForm = document.getElementById('delete-gallery-image-form');
    if (deleteGalleryForm) {
        document.querySelectorAll('.js-delete-gallery-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const url = this.getAttribute('data-delete-url');
                if (!url) return;
                if (confirm('Xóa ảnh này khỏi thư viện Gallery?')) {
                    deleteGalleryForm.setAttribute('action', url);
                    deleteGalleryForm.submit();
                }
            });
        });
    }
});
</script>
@endpush
