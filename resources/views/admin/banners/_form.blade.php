@php
    /** @var \App\Models\Banner|null $banner */
    $banner = $banner ?? null;
    $existingImageUrl = $banner?->image_url;
    $selectedPosition = old('position', $banner?->position ?? 'hero');
    $isActive = (bool) old('is_active', $banner ? $banner->is_active : true);
@endphp

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <x-input
            name="title"
            label="Tiêu đề banner"
            :value="$banner?->title ?? ''"
            :required="true"
            placeholder="Nhập tiêu đề banner"
            maxlength="150"
        />
    </div>

    <div class="col-12 col-lg-4">
        <label for="position" class="form-label fw-medium small text-dark mb-1">
            Vị trí hiển thị <span class="text-danger">*</span>
        </label>
        <select id="position"
                name="position"
                class="form-select @error('position') is-invalid @enderror"
                required>
            @foreach($positions as $key => $cfg)
                <option value="{{ $key }}" @selected($selectedPosition === $key)>{{ $cfg['label'] }}</option>
            @endforeach
        </select>
        @error('position')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <div id="banner-position-note"
             class="alert alert-secondary border-0 rounded-3 py-2 px-3 small mb-0 d-flex align-items-start gap-2 {{ $selectedPosition === 'promo_bar' ? '' : 'd-none' }}">
            <i class="bi bi-info-circle mt-1 flex-shrink-0"></i>
            <span id="banner-position-note-text">
                @if($selectedPosition === 'promo_bar')
                    Vị trí Thanh khuyến mãi ngoài trang chủ chỉ hiển thị tiêu đề và nút liên kết trên dải đen đầu trang (không hiển thị ảnh). Ảnh tải lên dùng để minh họa trong quản trị hoặc dự phòng khi chuyển sang vị trí khác.
                @endif
            </span>
        </div>
    </div>

    <div class="col-12">
        <x-input
            name="subtitle"
            label="Phụ đề / Mô tả ngắn"
            :value="$banner?->subtitle ?? ''"
            placeholder="Mô tả nổi bật hiển thị bên dưới tiêu đề banner (không bắt buộc)"
            maxlength="255"
        />
    </div>

    <div class="col-12">
        <label for="image" class="form-label fw-medium small text-dark mb-1">
            Hình ảnh banner @if(! $banner)<span class="text-danger">*</span>@endif
        </label>
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-3 p-3 rounded-3 border bg-light">
            <div class="flex-shrink-0">
                <div id="banner-image-placeholder"
                     class="rounded-3 border bg-white text-muted d-flex flex-column align-items-center justify-content-center {{ $existingImageUrl ? 'd-none' : '' }}"
                     style="width: 220px; height: 110px;">
                    <i class="bi bi-image fs-3"></i>
                    <span class="small">Chưa chọn ảnh</span>
                </div>
                <img id="banner-image-preview"
                     src="{{ $existingImageUrl ?? '' }}"
                     alt="Xem trước ảnh banner"
                     class="rounded-3 border bg-white object-fit-cover {{ $existingImageUrl ? '' : 'd-none' }}"
                     style="width: 220px; height: 110px;">
            </div>

            <div class="flex-grow-1">
                <input type="file"
                       id="image"
                       name="image"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       class="form-control form-control-sm @error('image') is-invalid @enderror"
                       @required(! $banner)>
                <div class="form-text">
                    Chấp nhận JPG, JPEG, PNG, WEBP. Dung lượng tối đa 2MB.
                    @if($banner)
                        Để trống nếu muốn giữ nguyên ảnh hiện tại.
                    @endif
                </div>
                @error('image')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <x-input
            name="link_url"
            label="Liên kết đích"
            :value="$banner?->link_url ?? ''"
            placeholder="Nhập đường dẫn đích (/sneakers?sale=1 hoặc https://...)"
            help="Đường dẫn nội bộ bắt đầu bằng dấu / hoặc địa chỉ web đầy đủ."
            maxlength="255"
        />
    </div>

    <div class="col-12 col-md-4">
        <x-input
            name="button_text"
            label="Nội dung nút hành động (CTA)"
            :value="$banner?->button_text ?? ''"
            placeholder="Nhập nhãn nút (Khám phá ngay, Săn Sale...)"
            maxlength="50"
        />
    </div>

    <div class="col-12 col-md-2">
        <x-input
            name="sort_order"
            label="Thứ tự"
            type="number"
            :value="$banner?->sort_order ?? 0"
            :required="true"
            min="0"
            max="65535"
            help="Số nhỏ hiện trước."
        />
    </div>

    <div class="col-12">
        <div class="p-3 rounded-3 border bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <div class="fw-medium small text-dark">Trạng thái hiển thị trên trang chủ</div>
                <div class="text-muted" style="font-size: 0.8rem;">Bật để banner xuất hiện ngay ở vị trí đã chọn ngoài trang bán hàng.</div>
            </div>
            <div class="form-check form-switch mb-0">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input"
                       type="checkbox"
                       role="switch"
                       id="is_active"
                       name="is_active"
                       value="1"
                       @checked($isActive)>
                <label class="form-check-label small fw-medium" for="is_active">Đang hiển thị</label>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const positionSelect = document.getElementById('position');
        const positionNote = document.getElementById('banner-position-note');
        const positionNoteText = document.getElementById('banner-position-note-text');

        const positionHints = {
            promo_bar: 'Vị trí Thanh khuyến mãi ngoài trang chủ chỉ hiển thị tiêu đề và nút liên kết trên dải đen đầu trang (không hiển thị ảnh). Ảnh tải lên dùng để minh họa trong quản trị hoặc dự phòng khi chuyển sang vị trí khác.',
            mid_section: 'Vị trí Khu vực giữa trang hiển thị khối quảng bá ở giữa trang chủ (giữa mục Sản phẩm nổi bật và Đang ưu đãi giá tốt).',
        };

        function syncPositionNote() {
            if (!positionSelect || !positionNote || !positionNoteText) return;
            const hint = positionHints[positionSelect.value] ?? '';
            if (hint) {
                positionNoteText.textContent = hint;
                positionNote.classList.remove('d-none');
            } else {
                positionNote.classList.add('d-none');
            }
        }

        if (positionSelect) {
            positionSelect.addEventListener('change', syncPositionNote);
            syncPositionNote();
        }

        const fileInput = document.getElementById('image');
        const previewImg = document.getElementById('banner-image-preview');
        const placeholder = document.getElementById('banner-image-placeholder');

        if (!fileInput || !previewImg || !placeholder) return;

        let activeObjectUrl = null;

        fileInput.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (!file) return;

            if (activeObjectUrl) {
                URL.revokeObjectURL(activeObjectUrl);
            }

            activeObjectUrl = URL.createObjectURL(file);
            previewImg.src = activeObjectUrl;
            previewImg.classList.remove('d-none');
            placeholder.classList.add('d-none');
        });
    });
</script>
@endpush
