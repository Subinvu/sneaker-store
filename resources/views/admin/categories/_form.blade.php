@php
    /** @var \App\Models\Category|null $category */
    $category = $category ?? null;
@endphp

<div class="row g-3">
    <div class="col-12 col-md-6">
        <x-input
            name="name"
            label="Tên danh mục"
            :value="$category?->name ?? ''"
            :required="true"
            placeholder="Ví dụ: Lifestyle, Running, Basketball..."
            maxlength="120"
        />
    </div>

    <div class="col-12 col-md-6">
        <x-input
            name="slug"
            label="Đường dẫn (Slug)"
            :value="$category?->slug ?? ''"
            placeholder="Để trống sẽ tự tạo từ tên danh mục"
            help="Chỉ dùng chữ thường không dấu, số và dấu gạch ngang (ví dụ: running-shoes)."
            maxlength="140"
        />
    </div>

    <div class="col-12">
        <label for="description" class="form-label fw-medium small text-dark mb-1">Mô tả danh mục</label>
        <textarea
            id="description"
            name="description"
            rows="4"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Mô tả ngắn gọn đặc trưng của nhóm giày thuộc danh mục này..."
        >{{ old('description', $category?->description ?? '') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
