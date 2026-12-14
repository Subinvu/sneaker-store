@extends('admin.layouts.main')

@section('title', 'Quản lý Danh mục — SneakerHub Admin')
@section('page_title', 'Danh mục sản phẩm')

@section('breadcrumb')
    <li class="breadcrumb-item active">Danh mục</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Quản lý Danh mục</h1>
            <p class="text-muted small mb-0">Phân nhóm các dòng giày Sneaker trên hệ thống cửa hàng.</p>
        </div>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-sm btn-sh-primary">
            <i class="bi bi-plus-lg me-1"></i> Thêm danh mục
        </a>
    </div>

    {{-- Thanh tìm kiếm --}}
    <div class="admin-card p-3 mb-4">
        <form action="{{ route('admin.categories.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="search"
                           name="kw"
                           value="{{ $kw }}"
                           class="form-control"
                           placeholder="Tìm theo tên danh mục hoặc slug...">
                </div>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary px-3">Tìm kiếm</button>
                @if($kw !== '')
                    <a href="{{ route('admin.categories.index') }}" class="btn btn-sm btn-sh-outline px-3">Xóa lọc</a>
                @endif
            </div>
            <div class="col-12 col-md text-md-end small text-muted">
                Tổng cộng <strong class="text-dark">{{ $categories->total() }}</strong> danh mục
            </div>
        </form>
    </div>

    {{-- Bảng danh sách --}}
    <div class="admin-card overflow-hidden">
        <div class="table-responsive">
            <table class="table admin-table table-hover mb-0">
                <thead>
                    <tr>
                        <th style="width: 56px;">STT</th>
                        <th>Tên danh mục</th>
                        <th>Slug</th>
                        <th>Mô tả</th>
                        <th class="text-center" style="width: 120px;">Sản phẩm</th>
                        <th style="width: 140px;">Ngày tạo</th>
                        <th class="text-end" style="width: 88px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        @php
                            $stt = ($categories->currentPage() - 1) * $categories->perPage() + $loop->iteration;
                            $confirmMessage = $category->sneakers_count > 0
                                ? "Danh mục \"{$category->name}\" hiện đang gắn với {$category->sneakers_count} sản phẩm. Khi xóa, các sản phẩm vẫn được giữ lại (chỉ gỡ liên kết danh mục). Bạn có chắc muốn xóa?"
                                : "Bạn có chắc muốn xóa danh mục \"{$category->name}\"?";
                        @endphp
                        <tr class="js-clickable-row"
                            data-href="{{ route('admin.categories.edit', $category) }}"
                            style="cursor: pointer;"
                            title="Nhấn để chỉnh sửa danh mục {{ $category->name }}">
                            <td class="text-muted">{{ $stt }}</td>
                            <td class="fw-semibold text-dark">{{ $category->name }}</td>
                            <td>
                                <span class="badge text-bg-light border fw-normal text-secondary">{{ $category->slug }}</span>
                            </td>
                            <td class="text-muted small" style="max-width: 320px;">
                                {{ \Illuminate\Support\Str::limit($category->description ?? '—', 90) }}
                            </td>
                            <td class="text-center">
                                <span class="sh-badge {{ $category->sneakers_count > 0 ? 'sh-badge-info' : 'sh-badge-neutral' }}">
                                    {{ $category->sneakers_count }} mẫu
                                </span>
                            </td>
                            <td class="text-muted small">{{ $category->created_at?->format('d/m/Y') }}</td>
                            <td class="text-end js-no-row-click">
                                <form action="{{ route('admin.categories.destroy', $category) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm="{{ $confirmMessage }}"
                                      onsubmit="return confirm(this.dataset.confirm);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger px-2 py-1"
                                            title="Xóa danh mục">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-folder2-open fs-3 d-block mb-2 opacity-50"></i>
                                @if($kw !== '')
                                    Không tìm thấy danh mục nào khớp từ khóa "<strong>{{ $kw }}</strong>".
                                @else
                                    Chưa có danh mục nào. Hãy bấm <strong>Thêm danh mục</strong> để bắt đầu.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Hiển thị {{ $categories->firstItem() }}–{{ $categories->lastItem() }} trên {{ $categories->total() }} danh mục
                </div>
                <div>
                    {{ $categories->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.js-clickable-row').forEach((row) => {
            row.addEventListener('click', (event) => {
                if (event.target.closest('a, button, input, label, form, .js-no-row-click')) {
                    return;
                }
                if (window.getSelection && window.getSelection().toString().length > 0) {
                    return;
                }
                const href = row.dataset.href;
                if (!href) return;

                if (event.ctrlKey || event.metaKey) {
                    window.open(href, '_blank', 'noopener');
                } else {
                    window.location.href = href;
                }
            });
        });
    });
</script>
@endpush
