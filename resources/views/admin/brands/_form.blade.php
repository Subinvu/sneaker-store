@php
    /** @var \App\Models\Brand|null $brand */
    $brand = $brand ?? null;
    $existingLogoUrl = $brand?->logo_url;
@endphp

<div class="row g-3">
    <div class="col-12 col-md-6">
        <x-input
            name="name"
            label="Tên thương hiệu"
            :value="$brand?->name ?? ''"
            :required="true"
            placeholder="Ví dụ: Nike, Adidas, New Balance..."
            maxlength="100"
        />
    </div>

    <div class="col-12 col-md-6">
        <x-input
            name="slug"
            label="Đường dẫn (Slug)"
            :value="$brand?->slug ?? ''"
            placeholder="Để trống sẽ tự tạo từ tên thương hiệu"
            help="Chỉ dùng chữ thường không dấu, số và dấu gạch ngang (ví dụ: new-balance)."
            maxlength="120"
        />
    </div>

    <div class="col-12">
        <label for="logo" class="form-label fw-medium small text-dark mb-1">Logo thương hiệu</label>
        <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-3 p-3 rounded-3 border bg-light">
            <div class="flex-shrink-0">
                <div id="brand-logo-placeholder"
                     class="rounded-3 border bg-white text-muted d-flex flex-column align-items-center justify-content-center {{ $existingLogoUrl ? 'd-none' : '' }}"
                     style="width: 88px; height: 88px;">
                    <i class="bi bi-image fs-4"></i>
                    <span style="font-size: 0.7rem;">Chưa có logo</span>
                </div>
                <img id="brand-logo-preview"
                     src="{{ $existingLogoUrl ?? '' }}"
                     alt="Xem trước logo"
                     class="rounded-3 border bg-white object-fit-contain p-2 {{ $existingLogoUrl ? '' : 'd-none' }}"
                     style="width: 88px; height: 88px;">
            </div>

            <div class="flex-grow-1">
                <input type="file"
                       id="logo"
                       name="logo"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                       class="form-control form-control-sm @error('logo') is-invalid @enderror">
                <div class="form-text">Chấp nhận JPG, JPEG, PNG, WEBP. Dung lượng tối đa 2MB.</div>
                @error('logo')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror

                @if($existingLogoUrl)
                    <div class="form-check mt-2">
                        <input class="form-check-input"
                               type="checkbox"
                               value="1"
                               id="remove_logo"
                               name="remove_logo"
                               @checked(old('remove_logo'))>
                        <label class="form-check-label small text-muted" for="remove_logo">
                            Gỡ logo hiện tại (không dùng ảnh logo)
                        </label>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12">
        <label for="description" class="form-label fw-medium small text-dark mb-1">Mô tả thương hiệu</label>
        <textarea
            id="description"
            name="description"
            rows="4"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Giới thiệu ngắn gọn về thương hiệu và các dòng giày nổi bật..."
        >{{ old('description', $brand?->description ?? '') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const fileInput = document.getElementById('logo');
        const previewImg = document.getElementById('brand-logo-preview');
        const placeholder = document.getElementById('brand-logo-placeholder');
        const removeCheckbox = document.getElementById('remove_logo');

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

            if (removeCheckbox) {
                removeCheckbox.checked = false;
            }
        });

        if (removeCheckbox) {
            removeCheckbox.addEventListener('change', () => {
                if (removeCheckbox.checked && !fileInput.files?.length) {
                    previewImg.classList.add('d-none');
                    placeholder.classList.remove('d-none');
                } else if (previewImg.getAttribute('src')) {
                    previewImg.classList.remove('d-none');
                    placeholder.classList.add('d-none');
                }
            });
        }
    });
</script>
@endpush
