@extends('admin.layouts.main')

@section('title', ($isTrash ? 'Thùng rác Sneaker' : 'Quản lý sản phẩm Sneaker') . ' — SneakerHub Admin')
@section('page_title', $isTrash ? 'Thùng rác sản phẩm Sneaker' : 'Sản phẩm Sneaker')

@section('breadcrumb')
    @if($isTrash)
        <li class="breadcrumb-item">
            <a href="{{ route('admin.sneakers.index') }}" class="text-muted">Sản phẩm Sneaker</a>
        </li>
        <li class="breadcrumb-item active">Thùng rác</li>
    @else
        <li class="breadcrumb-item active">Sản phẩm Sneaker</li>
    @endif
@endsection

@section('content')
    @php
        $genderLabels = [
            'men' => 'Nam',
            'women' => 'Nữ',
            'unisex' => 'Unisex',
            'kids' => 'Trẻ em',
        ];
        $hasFilters = $kw !== '' || $brandId || $categoryId || $status || $gender;
    @endphp

    {{-- Header & Nút hành động --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h4 fw-bold mb-1">
                {{ $isTrash ? 'Thùng rác Sneaker (Đã xóa mềm)' : 'Danh sách sản phẩm Sneaker' }}
            </h1>
            <p class="text-muted small mb-0">
                @if($isTrash)
                    Các sản phẩm đã xóa mềm vẫn giữ nguyên hình ảnh để khôi phục. Xóa vĩnh viễn sẽ dọn sạch file ảnh trên máy chủ.
                @else
                    Quản lý mẫu giày, biến thể Màu × Size × SKU, tồn kho và thư viện hình ảnh.
                @endif
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @if($isTrash)
                <a href="{{ route('admin.sneakers.index') }}" class="btn btn-sm btn-sh-outline">
                    <i class="bi bi-arrow-left me-1"></i> Danh sách chính ({{ $activeCount }})
                </a>
            @else
                <a href="{{ route('admin.sneakers.index', ['trash' => 1]) }}" class="btn btn-sm btn-sh-outline">
                    <i class="bi bi-trash3 me-1"></i> Thùng rác
                    <span class="badge text-bg-dark ms-1">{{ $trashedCount }}</span>
                </a>
                <a href="{{ route('admin.sneakers.create') }}" class="btn btn-sm btn-sh-primary">
                    <i class="bi bi-plus-lg me-1"></i> Thêm sản phẩm
                </a>
            @endif
        </div>
    </div>

    {{-- Bộ lọc đa tiêu chí --}}
    <div class="admin-card p-3 mb-3">
        <form method="GET" action="{{ route('admin.sneakers.index') }}" class="row g-2 align-items-end">
            @if($isTrash)
                <input type="hidden" name="trash" value="1">
            @endif

            <div class="col-12 col-md-6 col-lg-4 col-xl-2">
                <label for="filter-kw" class="form-label small fw-medium text-muted mb-1">Từ khóa</label>
                <input type="search"
                       id="filter-kw"
                       name="kw"
                       value="{{ $kw }}"
                       class="form-control form-control-sm"
                       placeholder="Tên giày, mã sản phẩm...">
            </div>

            <div class="col-6 col-md-3 col-lg-4 col-xl-2">
                <label for="filter-brand" class="form-label small fw-medium text-muted mb-1">Thương hiệu</label>
                <select id="filter-brand" name="brand_id" class="form-select form-select-sm">
                    <option value="">Tất cả hãng</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((string) $brandId === (string) $brand->id)>
                            {{ $brand->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3 col-lg-4 col-xl-2">
                <label for="filter-category" class="form-label small fw-medium text-muted mb-1">Danh mục</label>
                <select id="filter-category" name="category_id" class="form-select form-select-sm">
                    <option value="">Tất cả danh mục</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-4 col-xl-2">
                <label for="filter-status" class="form-label small fw-medium text-muted mb-1">Trạng thái</label>
                <select id="filter-status" name="status" class="form-select form-select-sm">
                    <option value="">Tất cả</option>
                    <option value="active" @selected($status === 'active')>Đang bán</option>
                    <option value="draft" @selected($status === 'draft')>Bản nháp</option>
                    <option value="out_of_stock" @selected($status === 'out_of_stock')>Hết hàng</option>
                </select>
            </div>

            <div class="col-6 col-md-4 col-lg-4 col-xl-2">
                <label for="filter-gender" class="form-label small fw-medium text-muted mb-1">Giới tính</label>
                <select id="filter-gender" name="gender" class="form-select form-select-sm">
                    <option value="">Tất cả</option>
                    @foreach($genderLabels as $key => $label)
                        <option value="{{ $key }}" @selected($gender === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-4 col-lg-4 col-xl-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary flex-grow-1">
                    <i class="bi bi-funnel me-1"></i> Lọc
                </button>
                @if($hasFilters)
                    <a href="{{ route('admin.sneakers.index', $isTrash ? ['trash' => 1] : []) }}"
                       class="btn btn-sm btn-sh-outline"
                       title="Xóa bộ lọc">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Bảng danh sách sản phẩm --}}
    <div class="admin-card overflow-hidden">
        <div class="px-3 py-2 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light bg-opacity-50">
            <span class="small text-muted">
                Hiển thị <strong>{{ $sneakers->count() }}</strong> / <strong>{{ $sneakers->total() }}</strong> sản phẩm
                @if($hasFilters)
                    <span class="text-dark">(đang áp dụng bộ lọc)</span>
                @endif
            </span>
            @if($sneakers->hasPages())
                <span class="small text-muted">
                    Trang {{ $sneakers->currentPage() }} / {{ $sneakers->lastPage() }}
                </span>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table admin-table mb-0 align-middle">
                <thead>
                    <tr>
                        <th class="ps-3" style="width: 52px;">#</th>
                        <th style="min-width: 280px;">Sản phẩm</th>
                        <th style="min-width: 140px;">Hãng / Danh mục</th>
                        <th style="min-width: 135px;">Giá bán</th>
                        <th class="text-center" style="min-width: 110px;">Tồn kho</th>
                        <th style="min-width: 115px;">Trạng thái</th>
                        @if($isTrash)
                            <th style="min-width: 130px;">Ngày xóa</th>
                        @endif
                        <th class="text-end pe-3" style="min-width: 170px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sneakers as $sneaker)
                        @php
                            $stt = ($sneakers->currentPage() - 1) * $sneakers->perPage() + $loop->iteration;
                            $totalStock = (int) ($sneaker->variants_sum_stock ?? 0);
                        @endphp
                        <tr>
                            <td class="ps-3 text-muted small">{{ $stt }}</td>

                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-2 border overflow-hidden flex-shrink-0"
                                         style="width: 56px; height: 44px; background-color: #f5f5f5;">
                                        <img src="{{ $sneaker->thumb_url }}"
                                             alt="{{ $sneaker->name }}"
                                             class="w-100 h-100 object-fit-cover"
                                             loading="lazy">
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark text-truncate" style="max-width: 260px;">
                                            @if(! $isTrash)
                                                <a href="{{ route('admin.sneakers.show', $sneaker) }}" class="text-decoration-none">
                                                    {{ $sneaker->name }}
                                                </a>
                                            @else
                                                {{ $sneaker->name }}
                                            @endif
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 text-muted" style="font-size: 0.78rem;">
                                            <span class="font-monospace text-dark">{{ $sneaker->style_code }}</span>
                                            @if($sneaker->silhouette)
                                                <span>· {{ $sneaker->silhouette }}</span>
                                            @endif
                                            <span>· {{ $genderLabels[$sneaker->gender] ?? $sneaker->gender }}</span>
                                            @if($sneaker->is_featured)
                                                <span class="sh-badge sh-badge-neutral py-0 px-2" style="font-size: 0.68rem;">Nổi bật</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="fw-medium">{{ $sneaker->brand->name ?? 'Chưa gắn hãng' }}</div>
                                <div class="text-muted small">{{ $sneaker->category->name ?? 'Chưa phân loại' }}</div>
                            </td>

                            <td>
                                <div class="sh-price">
                                    {{ number_format($sneaker->effective_price, 0, ',', '.') }} ₫
                                </div>
                                @if($sneaker->discount_percent > 0)
                                    <div class="d-flex align-items-center gap-1">
                                        <span class="sh-price-old" style="font-size: 0.76rem;">
                                            {{ number_format((int) $sneaker->price, 0, ',', '.') }} ₫
                                        </span>
                                        <span class="sh-badge sh-badge-danger py-0 px-1" style="font-size: 0.68rem;">
                                            -{{ $sneaker->discount_percent }}%
                                        </span>
                                    </div>
                                @endif
                            </td>

                            <td class="text-center">
                                <div class="fw-semibold {{ $totalStock === 0 ? 'text-danger' : ($totalStock <= 5 ? 'text-warning-emphasis' : 'text-dark') }}">
                                    {{ number_format($totalStock) }} đôi
                                </div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    {{ $sneaker->variants_count }} biến thể
                                </div>
                            </td>

                            <td>
                                <x-status-badge :status="$sneaker->status" />
                            </td>

                            @if($isTrash)
                                <td class="text-muted small">
                                    {{ $sneaker->deleted_at?->format('d/m/Y H:i') }}
                                </td>
                            @endif

                            <td class="text-end pe-3">
                                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                    @if($isTrash)
                                        <form method="POST"
                                              action="{{ route('admin.sneakers.restore', $sneaker->id) }}"
                                              class="d-inline">
                                            @csrf
                                            <button type="submit"
                                                    class="btn btn-sm btn-sh-outline py-1 px-2"
                                                    title="Khôi phục sản phẩm">
                                                <i class="bi bi-arrow-counterclockwise me-1"></i>Khôi phục
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('admin.sneakers.force-delete', $sneaker->id) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Xóa VĨNH VIỄN sản phẩm này cùng toàn bộ ảnh đại diện & gallery? Thao tác không thể hoàn tác!');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger py-1 px-2"
                                                    title="Xóa vĩnh viễn">
                                                <i class="bi bi-trash-fill"></i>
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.sneakers.show', $sneaker) }}"
                                           class="btn btn-sm btn-sh-outline py-1 px-2"
                                           title="Xem chi tiết">
                                            <i class="bi bi-eye"></i>
                                        </a>

                                        <a href="{{ route('admin.sneakers.edit', $sneaker) }}"
                                           class="btn btn-sm btn-sh-outline py-1 px-2"
                                           title="Chỉnh sửa">
                                            <i class="bi bi-pencil"></i>
                                        </a>

                                        <form method="POST"
                                              action="{{ route('admin.sneakers.destroy', $sneaker) }}"
                                              class="d-inline"
                                              data-confirm="Đưa sản phẩm &quot;{{ $sneaker->name }}&quot; vào thùng rác?"
                                              onsubmit="return confirm(this.dataset.confirm);">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger py-1 px-2"
                                                    title="Chuyển vào thùng rác">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isTrash ? 8 : 7 }}" class="text-center py-5 text-muted">
                                <i class="bi {{ $isTrash ? 'bi-trash3' : 'bi-box-seam' }} fs-2 d-block mb-2 opacity-50"></i>
                                <div class="fw-medium text-dark mb-1">
                                    {{ $isTrash ? 'Thùng rác đang trống.' : 'Không tìm thấy sản phẩm nào phù hợp.' }}
                                </div>
                                <div class="small">
                                    @if($hasFilters)
                                        Thử thay đổi hoặc xóa bộ lọc để xem toàn bộ danh sách.
                                    @elseif(! $isTrash)
                                        Nhấn <strong>"Thêm sản phẩm"</strong> để tạo đôi Sneaker đầu tiên.
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($sneakers->hasPages())
            <div class="px-3 py-3 border-top d-flex justify-content-center justify-content-md-end">
                {{ $sneakers->links() }}
            </div>
        @endif
    </div>
@endsection
