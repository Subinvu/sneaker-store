@extends('admin.layouts.main')

@section('title', $sneaker->name . ' — Chi tiết Sneaker')
@section('page_title', 'Chi tiết sản phẩm Sneaker')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('admin.sneakers.index') }}" class="text-muted">Sản phẩm Sneaker</a>
    </li>
    <li class="breadcrumb-item active">{{ $sneaker->style_code }}</li>
@endsection

@section('content')
    @php
        $genderLabels = [
            'men' => 'Nam',
            'women' => 'Nữ',
            'unisex' => 'Unisex',
            'kids' => 'Trẻ em',
        ];
        $fitLabels = [
            'true_to_size' => 'Chuẩn size (True to size)',
            'runs_small' => 'Form ôm / nhỏ (Nên tăng 0.5 size)',
            'runs_large' => 'Form rộng (Nên lùi 0.5 size)',
        ];
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h4 fw-bold mb-0">{{ $sneaker->name }}</h1>
                <x-status-badge :status="$sneaker->status" />
                @if($sneaker->is_featured)
                    <span class="sh-badge sh-badge-neutral">Nổi bật</span>
                @endif
            </div>
            <div class="text-muted small">
                Style Code: <span class="font-monospace text-dark fw-medium">{{ $sneaker->style_code }}</span>
                · Slug: <span class="font-monospace">{{ $sneaker->slug }}</span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.sneakers.index') }}" class="btn btn-sm btn-sh-outline">
                <i class="bi bi-arrow-left me-1"></i> Danh sách
            </a>
            <a href="{{ route('admin.sneakers.edit', $sneaker) }}" class="btn btn-sm btn-sh-primary">
                <i class="bi bi-pencil me-1"></i> Chỉnh sửa
            </a>
            <form method="POST"
                  action="{{ route('admin.sneakers.destroy', $sneaker) }}"
                  onsubmit="return confirm('Đưa sản phẩm này vào thùng rác?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash me-1"></i> Xóa mềm
                </button>
            </form>
        </div>
    </div>

    <div class="row g-4">
        {{-- Cột trái: Ảnh đại diện & Gallery --}}
        <div class="col-lg-5">
            <div class="admin-card p-3 mb-4">
                <div class="sh-eyebrow mb-2">Ảnh đại diện</div>
                <div class="rounded-3 border overflow-hidden mb-3"
                     style="background-color: #f5f5f5; aspect-ratio: 4 / 3;">
                    <img src="{{ $sneaker->thumb_url }}"
                         alt="{{ $sneaker->name }}"
                         class="w-100 h-100 object-fit-cover">
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="sh-eyebrow">Thư viện ảnh Gallery ({{ $sneaker->images->count() }})</span>
                    <a href="{{ route('admin.sneakers.edit', $sneaker) }}#gallery-section" class="small text-muted text-decoration-underline">
                        Quản lý ảnh
                    </a>
                </div>

                @if($sneaker->images->isNotEmpty())
                    <div class="row g-2">
                        @foreach($sneaker->images as $img)
                            <div class="col-4">
                                <div class="border rounded-2 overflow-hidden bg-light" style="aspect-ratio: 4 / 3;">
                                    <img src="{{ $img->image_url }}"
                                         alt="{{ $img->caption ?? $sneaker->name }}"
                                         class="w-100 h-100 object-fit-cover"
                                         loading="lazy">
                                </div>
                                <div class="text-muted text-truncate mt-1" style="font-size: 0.72rem;">
                                    @if($img->color)
                                        <span class="sh-swatch-dot me-1 align-middle"
                                              style="width: 9px; height: 9px; background-color: {{ $img->color->hex_code ?? '#d1d5db' }};"></span>
                                        {{ $img->color->name }}
                                    @elseif($img->caption)
                                        {{ $img->caption }}
                                    @else
                                        Ảnh #{{ $loop->iteration }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-muted small py-3 text-center border rounded-2 bg-light">
                        Chưa có ảnh Gallery bổ sung.
                    </div>
                @endif
            </div>
        </div>

        {{-- Cột phải: Thông số kỹ thuật & Giá --}}
        <div class="col-lg-7">
            <div class="admin-card p-3 p-md-4 mb-4">
                <div class="sh-eyebrow mb-3">Thông tin sản phẩm</div>

                <div class="row g-3 mb-3 pb-3 border-bottom">
                    <div class="col-sm-6">
                        <div class="small text-muted">Giá bán hiện tại</div>
                        <div class="d-flex align-items-baseline gap-2 mt-1">
                            <span class="h4 fw-bold mb-0 sh-price">
                                {{ number_format($sneaker->effective_price, 0, ',', '.') }} ₫
                            </span>
                            @if($sneaker->discount_percent > 0)
                                <span class="sh-price-old">
                                    {{ number_format((int) $sneaker->price, 0, ',', '.') }} ₫
                                </span>
                                <span class="sh-badge sh-badge-danger">-{{ $sneaker->discount_percent }}%</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="small text-muted">Tổng tồn kho hiện có</div>
                        <div class="h4 fw-bold mb-0 mt-1 {{ $totalStock === 0 ? 'text-danger' : '' }}">
                            {{ number_format($totalStock) }} đôi
                            <span class="small fw-normal text-muted">({{ $sneaker->variants->count() }} biến thể)</span>
                        </div>
                    </div>
                </div>

                <dl class="row mb-0 small g-2">
                    <dt class="col-sm-4 text-muted fw-medium">Thương hiệu</dt>
                    <dd class="col-sm-8 mb-1">{{ $sneaker->brand->name ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted fw-medium">Danh mục</dt>
                    <dd class="col-sm-8 mb-1">{{ $sneaker->category->name ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted fw-medium">Dòng giày (Silhouette)</dt>
                    <dd class="col-sm-8 mb-1">{{ $sneaker->silhouette ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted fw-medium">Giới tính</dt>
                    <dd class="col-sm-8 mb-1">{{ $genderLabels[$sneaker->gender] ?? $sneaker->gender }}</dd>

                    <dt class="col-sm-4 text-muted fw-medium">Tư vấn form giày</dt>
                    <dd class="col-sm-8 mb-1">{{ $fitLabels[$sneaker->fit_note] ?? $sneaker->fit_note }}</dd>

                    <dt class="col-sm-4 text-muted fw-medium">Chất liệu thân giày</dt>
                    <dd class="col-sm-8 mb-1">{{ $sneaker->upper_material ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted fw-medium">Ngày phát hành</dt>
                    <dd class="col-sm-8 mb-1">{{ $sneaker->release_date?->format('d/m/Y') ?? '—' }}</dd>

                    <dt class="col-sm-4 text-muted fw-medium">Cập nhật lần cuối</dt>
                    <dd class="col-sm-8 mb-1">{{ $sneaker->updated_at?->format('d/m/Y H:i') }}</dd>
                </dl>

                @if($sneaker->description)
                    <div class="mt-3 pt-3 border-top">
                        <div class="small text-muted fw-medium mb-1">Mô tả sản phẩm</div>
                        <p class="mb-0 small text-dark" style="white-space: pre-line;">{{ $sneaker->description }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Bảng danh sách Biến thể Màu × Size × SKU × Tồn kho --}}
    <div class="admin-card overflow-hidden mt-2">
        <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h2 class="h6 fw-bold mb-0">Danh sách biến thể (Màu × Size × SKU)</h2>
                <div class="small text-muted">Tồn kho thực tế được theo dõi theo từng mã SKU biến thể.</div>
            </div>
            <a href="{{ route('admin.sneakers.edit', $sneaker) }}#variants-section" class="btn btn-sm btn-sh-outline">
                <i class="bi bi-sliders me-1"></i> Chỉnh sửa biến thể
            </a>
        </div>

        <div class="table-responsive">
            <table class="table admin-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-3">#</th>
                        <th>Màu sắc</th>
                        <th>Size (EU)</th>
                        <th>Mã SKU</th>
                        <th>Giá bán áp dụng</th>
                        <th class="text-center">Tồn kho</th>
                        <th class="text-end pe-3">Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sneaker->variants as $variant)
                        <tr>
                            <td class="ps-3 text-muted small">{{ $loop->iteration }}</td>
                            <td>
                                <span class="sh-swatch-dot me-1 align-middle"
                                      style="background-color: {{ $variant->color->hex_code ?? '#d1d5db' }};"></span>
                                <span>{{ $variant->color->name ?? '—' }}</span>
                            </td>
                            <td class="fw-medium">EU {{ $variant->size->eu_size ?? '—' }}</td>
                            <td class="font-monospace small">{{ $variant->sku }}</td>
                            <td class="sh-price">
                                {{ number_format($variant->final_price, 0, ',', '.') }} ₫
                                @if($variant->price_override !== null)
                                    <span class="badge text-bg-light border text-muted fw-normal ms-1">Giá riêng</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if($variant->stock <= 0)
                                    <span class="sh-badge sh-badge-danger">Hết hàng (0)</span>
                                @elseif($variant->stock <= 3)
                                    <span class="sh-badge sh-badge-warning">Sắp hết ({{ $variant->stock }})</span>
                                @else
                                    <span class="fw-semibold">{{ $variant->stock }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                @if($variant->is_active)
                                    <span class="sh-badge sh-badge-success">Mở bán</span>
                                @else
                                    <span class="sh-badge sh-badge-neutral">Tạm ẩn</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted small">
                                Sản phẩm này chưa có biến thể Màu/Size nào. Hãy bấm <strong>Chỉnh sửa biến thể</strong> để bổ sung.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
