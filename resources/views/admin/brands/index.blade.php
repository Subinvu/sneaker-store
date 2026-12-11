@extends('admin.layouts.main')

@section('title', 'Quản lý Thương hiệu — SneakerHub Admin')
@section('page_title', 'Thương hiệu')

@section('breadcrumb')
    <li class="breadcrumb-item active">Thương hiệu</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Quản lý Thương hiệu</h1>
            <p class="text-muted small mb-0">Quản lý các hãng giày Sneaker, logo nhận diện và thông tin giới thiệu.</p>
        </div>
        <a href="{{ route('admin.brands.create') }}" class="btn btn-sm btn-sh-primary">
            <i class="bi bi-plus-lg me-1"></i> Thêm thương hiệu
        </a>
    </div>

    {{-- Thanh tìm kiếm --}}
    <div class="admin-card p-3 mb-4">
        <form action="{{ route('admin.brands.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                    <input type="search"
                           name="kw"
                           value="{{ $kw }}"
                           class="form-control"
                           placeholder="Tìm theo tên thương hiệu hoặc slug...">
                </div>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-sh-primary px-3">Tìm kiếm</button>
                @if($kw !== '')
                    <a href="{{ route('admin.brands.index') }}" class="btn btn-sm btn-sh-outline px-3">Xóa lọc</a>
                @endif
            </div>
            <div class="col-12 col-md text-md-end small text-muted">
                Tổng cộng <strong class="text-dark">{{ $brands->total() }}</strong> thương hiệu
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
                        <th style="width: 72px;">Logo</th>
                        <th>Tên thương hiệu</th>
                        <th>Slug</th>
                        <th>Mô tả</th>
                        <th class="text-center" style="width: 120px;">Sản phẩm</th>
                        <th style="width: 140px;">Ngày tạo</th>
                        <th class="text-end" style="width: 88px;">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($brands as $brand)
                        @php
                            $stt = ($brands->currentPage() - 1) * $brands->perPage() + $loop->iteration;
                            $confirmMessage = $brand->sneakers_count > 0
                                ? "Thương hiệu \"{$brand->name}\" hiện đang gắn với {$brand->sneakers_count} sản phẩm. Khi xóa, các sản phẩm vẫn được giữ lại (chỉ gỡ liên kết thương hiệu). Bạn có chắc muốn xóa?"
                                : "Bạn có chắc muốn xóa thương hiệu \"{$brand->name}\"?";
                            $initials = strtoupper(\Illuminate\Support\Str::substr($brand->name, 0, 2));
                        @endphp
                        <tr class="js-clickable-row"
                            data-href="{{ route('admin.brands.edit', $brand) }}"
                            style="cursor: pointer;"
                            title="Nhấn để chỉnh sửa thương hiệu {{ $brand->name }}">
                            <td class="text-muted">{{ $stt }}</td>
                            <td>
                                @if($brand->logo_url)
                                    <img src="{{ $brand->logo_url }}"
                                         alt="Logo {{ $brand->name }}"
                                         class="rounded-2 border bg-light object-fit-contain p-1"
                                         style="width: 44px; height: 44px;"
                                         loading="lazy">
                                @else
                                    <div class="rounded-2 border bg-light text-secondary fw-semibold small d-inline-flex align-items-center justify-content-center"
                                         style="width: 44px; height: 44px;">
                                        {{ $initials }}
                                    </div>
                                @endif
                            </td>
                            <td class="fw-semibold text-dark">{{ $brand->name }}</td>
                            <td>
                                <span class="badge text-bg-light border fw-normal text-secondary">{{ $brand->slug }}</span>
                            </td>
                            <td class="text-muted small" style="max-width: 280px;">
                                {{ \Illuminate\Support\Str::limit($brand->description ?? '—', 85) }}
                            </td>
                            <td class="text-center">
                                <span class="sh-badge {{ $brand->sneakers_count > 0 ? 'sh-badge-info' : 'sh-badge-neutral' }}">
                                    {{ $brand->sneakers_count }} mẫu
                                </span>
                            </td>
                            <td class="text-muted small">{{ $brand->created_at?->format('d/m/Y') }}</td>
                            <td class="text-end js-no-row-click">
                                <form action="{{ route('admin.brands.destroy', $brand) }}"
                                      method="POST"
                                      class="d-inline"
                                      data-confirm="{{ $confirmMessage }}"
                                      onsubmit="return confirm(this.dataset.confirm);">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-sm btn-outline-danger px-2 py-1"
                                            title="Xóa thương hiệu">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-award fs-3 d-block mb-2 opacity-50"></i>
                                @if($kw !== '')
                                    Không tìm thấy thương hiệu nào khớp từ khóa "<strong>{{ $kw }}</strong>".
                                @else
                                    Chưa có thương hiệu nào. Hãy bấm <strong>Thêm thương hiệu</strong> để bắt đầu.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($brands->hasPages())
            <div class="px-3 py-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Hiển thị {{ $brands->firstItem() }}–{{ $brands->lastItem() }} trên {{ $brands->total() }} thương hiệu
                </div>
                <div>
                    {{ $brands->links() }}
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
