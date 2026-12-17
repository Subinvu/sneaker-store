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
    <div class="col-lg-8">
        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">1. Thông tin sản phẩm</div>

            <x-input name="name"
                     label="Tên sản phẩm"
                     :value="$sneaker->name"
                     :required="true"
                     placeholder="Nhập tên sản phẩm" />

            <div class="row g-3">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-medium small text-dark mb-1">
                        Mã sản phẩm
                    </label>
                    <input type="text"
                           id="style_code_preview"
                           value="{{ $isEdit ? $sneaker->style_code : 'Hệ thống tự sinh khi lưu' }}"
                           class="form-control bg-light font-monospace text-muted"
                           readonly
                           disabled>
                </div>
                <div class="col-md-6">
                    <x-input name="silhouette"
                             label="Dòng giày"
                             :value="$sneaker->silhouette"
                             placeholder="Nhập tên dòng giày" />
                </div>
            </div>

            <x-input name="upper_material"
                     label="Chất liệu thân giày"
                     :value="$sneaker->upper_material"
                     placeholder="Nhập chất liệu thân giày" />

            <div class="mb-0">
                <label for="description" class="form-label fw-medium small text-dark mb-1">Mô tả</label>
                <textarea id="description"
                          name="description"
                          rows="4"
                          class="form-control @error('description') is-invalid @enderror"
                          placeholder="Nhập mô tả sản phẩm">{{ old('description', $sneaker->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="admin-card p-3 p-md-4 mb-4" id="variants-section">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div class="sh-eyebrow">
                    2. Biến thể sản phẩm (<span id="variants-count-badge">{{ count($variantRows) }}</span>)
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button"
                            class="btn btn-sm btn-sh-outline"
                            data-bs-toggle="modal"
                            data-bs-target="#addColorModal">
                        <i class="bi bi-palette me-1"></i> Thêm màu
                    </button>
                    <button type="button" id="add-variant-btn" class="btn btn-sm btn-sh-primary">
                        <i class="bi bi-plus-lg me-1"></i> Thêm biến thể
                    </button>
                </div>
            </div>

            <div id="color-added-feedback" class="alert alert-success py-2 small mb-3 d-none"></div>

            @error('variants')
                <div class="alert alert-danger py-2 small mb-3">{{ $message }}</div>
            @enderror

            <div class="table-responsive border rounded-3">
                <table class="table admin-table mb-0 align-top">
                    <thead>
                        <tr>
                            <th style="min-width: 155px;">Màu sắc <span class="text-danger">*</span></th>
                            <th style="min-width: 110px;">Kích cỡ <span class="text-danger">*</span></th>
                            <th style="min-width: 175px;">Mã kho biến thể</th>
                            <th style="min-width: 125px;">Giá riêng</th>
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
                                        <option value="">Chọn màu</option>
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
                                        <option value="">Chọn cỡ</option>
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
                                           placeholder="Tự sinh theo màu và cỡ"
                                           readonly
                                           disabled>
                                </td>

                                <td>
                                    <input type="number"
                                           name="variants[{{ $idx }}][price_override]"
                                           value="{{ $row['price_override'] ?? '' }}"
                                           min="1000"
                                           max="999999999"
                                           step="1000"
                                           class="form-control form-control-sm @error("variants.{$idx}.price_override") is-invalid @enderror"
                                           placeholder="Theo giá gốc">
                                    @error("variants.{$idx}.price_override")
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </td>

                                <td>
                                    <input type="number"
                                           name="variants[{{ $idx }}][stock]"
                                           value="{{ $row['stock'] ?? 0 }}"
                                           min="0"
                                           max="999999"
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
                                            title="Xóa dòng">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div id="variants-empty-hint" class="text-muted small text-center py-3 {{ count($variantRows) > 0 ? 'd-none' : '' }}">
                Chưa có biến thể nào.
            </div>
        </div>

        <div class="admin-card p-3 p-md-4 mb-4 mb-lg-0" id="gallery-section">
            <div class="sh-eyebrow mb-3">3. Thư viện ảnh</div>

            @if($isEdit && $sneaker->images->isNotEmpty())
                <div class="mb-3">
                    <div class="small fw-medium text-dark mb-2">
                        Ảnh hiện có ({{ $sneaker->images->count() }})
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
                                                title="Xóa ảnh">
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
                                            Ảnh #{{ $img->sort_order }}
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
                        Gắn màu cho ảnh mới
                    </label>
                    <select id="gallery_color_id"
                            name="gallery_color_id"
                            class="form-select form-select-sm @error('gallery_color_id') is-invalid @enderror">
                        <option value="">Chung cho mọi màu</option>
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
                        Chú thích ảnh mới
                    </label>
                    <input type="text"
                           id="gallery_caption"
                           name="gallery_caption"
                           value="{{ old('gallery_caption') }}"
                           class="form-control form-control-sm @error('gallery_caption') is-invalid @enderror"
                           placeholder="Nhập chú thích cho ảnh">
                    @error('gallery_caption')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-2">
                <label for="gallery-input" class="form-label fw-medium small text-dark mb-1">
                    Thêm ảnh chi tiết
                </label>
                <input type="file"
                       id="gallery-input"
                       name="gallery[]"
                       multiple
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       class="form-control form-control-sm @if($errors->has('gallery') || $errors->has('gallery.*')) is-invalid @endif">
                <div class="form-text">Tối đa 8 ảnh mỗi lần, định dạng JPG, PNG, WEBP, dưới 2MB.</div>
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

    <div class="col-lg-4">
        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">Ảnh đại diện</div>

            <div class="rounded-3 border overflow-hidden mb-3 position-relative"
                 style="background-color: #f5f5f5; aspect-ratio: 4 / 3;">
                <img id="thumbnail-preview-img"
                     src="{{ $sneaker->thumb_url }}"
                     alt="Ảnh đại diện sản phẩm"
                     class="w-100 h-100 object-fit-cover">
            </div>

            <label for="thumbnail-input" class="form-label fw-medium small text-dark mb-1">
                {{ $isEdit ? 'Chọn ảnh mới' : 'Chọn ảnh' }}
            </label>
            <input type="file"
                   id="thumbnail-input"
                   name="thumbnail"
                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                   class="form-control form-control-sm @error('thumbnail') is-invalid @enderror">
            <div id="thumbnail-file-meta" class="form-text">
                Định dạng JPG, PNG, WEBP, dưới 2MB. Nếu bỏ trống nhưng có tải ảnh chi tiết bên trái, hệ thống tự dùng ảnh đầu tiên làm ảnh đại diện.
            </div>
            @error('thumbnail')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>

        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">Giá bán</div>

            <x-input name="price"
                     type="number"
                     label="Giá gốc"
                     :value="$sneaker->price !== null ? (int) $sneaker->price : ''"
                     :required="true"
                     min="1000"
                     max="999999999"
                     step="1000"
                     placeholder="Nhập giá gốc (VNĐ)" />

            <x-input name="sale_price"
                     type="number"
                     label="Giá khuyến mãi"
                     :value="$sneaker->sale_price !== null ? (int) $sneaker->sale_price : ''"
                     min="1000"
                     max="999999999"
                     step="1000"
                     placeholder="Bỏ trống nếu không giảm" />
        </div>

        <div class="admin-card p-3 p-md-4 mb-4">
            <div class="sh-eyebrow mb-3">Phân loại và trạng thái</div>

            <div class="mb-3">
                <label for="brand_id" class="form-label fw-medium small text-dark mb-1">Thương hiệu</label>
                <select id="brand_id"
                        name="brand_id"
                        class="form-select @error('brand_id') is-invalid @enderror">
                    <option value="">Chưa chọn</option>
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
                    <option value="">Chưa chọn</option>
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
                    Form giày <span class="text-danger">*</span>
                </label>
                <select id="fit_note"
                        name="fit_note"
                        class="form-select @error('fit_note') is-invalid @enderror">
                    <option value="true_to_size" @selected(old('fit_note', $sneaker->fit_note) === 'true_to_size')>
                        Chuẩn cỡ
                    </option>
                    <option value="runs_small" @selected(old('fit_note', $sneaker->fit_note) === 'runs_small')>
                        Form ôm, nên tăng 0.5 cỡ
                    </option>
                    <option value="runs_large" @selected(old('fit_note', $sneaker->fit_note) === 'runs_large')>
                        Form rộng, nên lùi 0.5 cỡ
                    </option>
                </select>
                @error('fit_note')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <x-input name="release_date"
                     type="date"
                     label="Ngày phát hành"
                     min="1970-01-01"
                     max="2050-12-31"
                     :value="$sneaker->release_date?->format('Y-m-d')" />

            <div class="mb-3">
                <label for="status" class="form-label fw-medium small text-dark mb-1">
                    Trạng thái <span class="text-danger">*</span>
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
                    Sản phẩm nổi bật
                </label>
            </div>
        </div>

        <div class="admin-card p-3 d-grid gap-2">
            <button type="submit" class="btn btn-sh-primary">
                <i class="bi bi-check2-circle me-1"></i>
                {{ $isEdit ? 'Lưu thay đổi' : 'Tạo sản phẩm' }}
            </button>
            <a href="{{ route('admin.sneakers.index') }}" class="btn btn-sh-outline">
                Hủy
            </a>
        </div>
    </div>
</div>

<template id="variant-row-template">
    <tr class="variant-row">
        <td>
            <input type="hidden" name="variants[__INDEX__][id]" value="">
            <select name="variants[__INDEX__][color_id]" class="form-select form-select-sm variant-color">
                <option value="">Chọn màu</option>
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
                <option value="">Chọn cỡ</option>
                @foreach($sizes as $size)
                    <option value="{{ $size->id }}" data-eu="{{ $size->eu_size }}">EU {{ $size->eu_size }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="text"
                   value=""
                   class="form-control form-control-sm bg-light font-monospace text-muted variant-sku-preview"
                   placeholder="Tự sinh theo màu và cỡ"
                   readonly
                   disabled>
        </td>
        <td>
            <input type="number"
                   name="variants[__INDEX__][price_override]"
                   value=""
                   min="1000"
                   max="999999999"
                   step="1000"
                   class="form-control form-control-sm"
                   placeholder="Theo giá gốc">
        </td>
        <td>
            <input type="number"
                   name="variants[__INDEX__][stock]"
                   value="10"
                   min="0"
                   max="999999"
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
                    title="Xóa dòng">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
{{-- Modal thêm màu sắc nhanh bằng AJAX (đặt ngoài <form> chính để không lồng thẻ form) --}}
<div class="modal fade" id="addColorModal" tabindex="-1" aria-labelledby="addColorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom">
                <h2 class="modal-title h6 fw-bold mb-0" id="addColorModalLabel">Thêm màu sắc mới</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div id="add-color-error" class="alert alert-danger py-2 small d-none"></div>

                <div class="mb-3">
                    <label for="new-color-name" class="form-label fw-medium small text-dark mb-1">
                        Tên màu sắc <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="new-color-name"
                           class="form-control form-control-sm"
                           maxlength="60"
                           placeholder="Nhập tên màu sắc">
                </div>

                <div class="mb-1">
                    <label for="new-color-hex" class="form-label fw-medium small text-dark mb-1">
                        Mã màu hiển thị <span class="text-danger">*</span>
                    </label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="color"
                               id="new-color-picker"
                               value="#111827"
                               class="form-control form-control-color form-control-sm"
                               title="Chọn màu">
                        <input type="text"
                               id="new-color-hex"
                               value="#111827"
                               maxlength="7"
                               class="form-control form-control-sm font-monospace"
                               placeholder="#111827">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-sm btn-sh-outline" data-bs-dismiss="modal">Hủy</button>
                <button type="button" id="save-new-color-btn" class="btn btn-sm btn-sh-primary">
                    <i class="bi bi-check-lg me-1"></i> Lưu màu
                </button>
            </div>
        </div>
    </div>
</div>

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
                    thumbMeta.textContent = 'Định dạng JPG, PNG, WEBP, dưới 2MB. Nếu bỏ trống nhưng có tải ảnh chi tiết bên trái, hệ thống tự dùng ảnh đầu tiên làm ảnh đại diện.';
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
                    + (isNotImage ? ', tệp không phải ảnh hợp lệ' : '')
                    + (isTooLarge ? ', vượt quá 2MB' : '');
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
                if (confirm('Xóa ảnh này khỏi thư viện?')) {
                    deleteGalleryForm.setAttribute('action', url);
                    deleteGalleryForm.submit();
                }
            });
        });
    }

    // 5. Thêm màu sắc nhanh bằng AJAX Modal và đồng bộ vào toàn bộ dropdown màu trên trang
    const colorModalEl = document.getElementById('addColorModal');
    const colorNameInput = document.getElementById('new-color-name');
    const colorPicker = document.getElementById('new-color-picker');
    const colorHexInput = document.getElementById('new-color-hex');
    const colorErrBox = document.getElementById('add-color-error');
    const saveColorBtn = document.getElementById('save-new-color-btn');
    const colorFeedback = document.getElementById('color-added-feedback');

    if (colorPicker && colorHexInput) {
        colorPicker.addEventListener('input', function () {
            colorHexInput.value = this.value.toUpperCase();
        });
        colorHexInput.addEventListener('input', function () {
            const val = this.value.trim();
            if (/^#[0-9a-fA-F]{6}$/.test(val)) {
                colorPicker.value = val;
            }
        });
    }

    if (colorModalEl) {
        colorModalEl.addEventListener('shown.bs.modal', function () {
            if (colorErrBox) {
                colorErrBox.classList.add('d-none');
                colorErrBox.textContent = '';
            }
            if (colorNameInput) colorNameInput.focus();
        });
    }

    function appendColorOptionToSelect(selectEl, color) {
        if (!selectEl) return;
        const exists = Array.from(selectEl.options).some((opt) => String(opt.value) === String(color.id));
        if (exists) return;
        const opt = document.createElement('option');
        opt.value = String(color.id);
        opt.textContent = color.name;
        if (color.code) {
            opt.dataset.code = color.code;
        }
        selectEl.appendChild(opt);
    }

    if (saveColorBtn && colorNameInput && colorHexInput) {
        saveColorBtn.addEventListener('click', async function () {
            const name = colorNameInput.value.trim();
            const hexCode = colorHexInput.value.trim();
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (colorErrBox) {
                colorErrBox.classList.add('d-none');
                colorErrBox.textContent = '';
            }

            saveColorBtn.disabled = true;
            try {
                const res = await fetch("{{ route('admin.colors.store') }}", {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ name, hex_code: hexCode }),
                });

                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.ok) {
                    const firstErr = data?.errors ? Object.values(data.errors)[0]?.[0] : null;
                    if (colorErrBox) {
                        colorErrBox.textContent = firstErr || data.message || 'Không thể thêm màu mới.';
                        colorErrBox.classList.remove('d-none');
                    }
                    return;
                }

                const newColor = data.color;
                // Đồng bộ vào mọi dropdown biến thể hiện có
                document.querySelectorAll('select.variant-color').forEach(function (sel) {
                    appendColorOptionToSelect(sel, newColor);
                });
                // Đồng bộ vào <template> cho các dòng biến thể thêm mới sau này
                if (template && template.content) {
                    const tplSelect = template.content.querySelector('select.variant-color');
                    appendColorOptionToSelect(tplSelect, newColor);
                }
                // Đồng bộ vào ô Gắn màu cho ảnh mới ở mục 3
                appendColorOptionToSelect(document.getElementById('gallery_color_id'), newColor);

                // Tự chọn màu mới cho dòng biến thể cuối nếu dòng đó chưa chọn màu
                const rows = tbody ? tbody.querySelectorAll('tr.variant-row') : [];
                if (rows.length > 0) {
                    const lastRow = rows[rows.length - 1];
                    const lastSel = lastRow.querySelector('select.variant-color');
                    if (lastSel && lastSel.value === '') {
                        lastSel.value = String(newColor.id);
                        updateRowSkuPreview(lastRow);
                    }
                }

                colorNameInput.value = '';
                if (colorFeedback) {
                    colorFeedback.textContent = data.message;
                    colorFeedback.classList.remove('d-none');
                }
                if (colorModalEl && window.bootstrap) {
                    const modalInstance = window.bootstrap.Modal.getInstance(colorModalEl)
                        || new window.bootstrap.Modal(colorModalEl);
                    modalInstance.hide();
                }
            } catch (err) {
                if (colorErrBox) {
                    colorErrBox.textContent = 'Có lỗi kết nối, vui lòng thử lại.';
                    colorErrBox.classList.remove('d-none');
                }
            } finally {
                saveColorBtn.disabled = false;
            }
        });
    }
});
</script>
@endpush
