<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $kw = strtoupper(trim((string) $request->query('kw', '')));
        $likeKw = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kw).'%';
        $discountType = (string) $request->query('discount_type', '');
        $status = (string) $request->query('status', '');
        $now = now();

        $coupons = Coupon::query()
            ->withCount('orders')
            ->when($kw !== '', fn ($query) => $query->whereRaw("code LIKE ? ESCAPE '!'", [$likeKw]))
            ->when(in_array($discountType, ['percent', 'fixed'], true), fn ($query) => $query->where('discount_type', $discountType))
            ->when($status === 'active', function ($query) use ($now) {
                $query->where('is_active', true)
                    ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', $now))
                    ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
            })
            ->when($status === 'upcoming', function ($query) use ($now) {
                $query->where('is_active', true)
                    ->whereNotNull('starts_at')
                    ->where('starts_at', '>', $now);
            })
            ->when($status === 'expired', function ($query) use ($now) {
                $query->where(function ($sub) use ($now) {
                    $sub->where(fn ($q) => $q->whereNotNull('expires_at')->where('expires_at', '<', $now))
                        ->orWhere(fn ($q) => $q->whereNotNull('usage_limit')->whereColumn('used_count', '>=', 'usage_limit'));
                });
            })
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.coupons.index', compact('coupons', 'kw', 'discountType', 'status'));
    }

    public function create(): View
    {
        return view('admin.coupons.create');
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Coupon::create([
            'code' => $data['code'],
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_order_amount' => $data['min_order_amount'],
            'max_discount_amount' => $data['discount_type'] === 'percent' ? ($data['max_discount_amount'] ?? null) : null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'used_count' => 0,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => (bool) $data['is_active'],
        ]);

        return redirect()
            ->route('admin.coupons.index')
            ->with('ok', "Đã tạo mã giảm giá \"{$data['code']}\" thành công.");
    }

    public function edit(Coupon $coupon): View
    {
        $coupon->loadCount('orders');

        return view('admin.coupons.edit', compact('coupon'));
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $data = $request->validated();

        $coupon->update([
            'code' => $data['code'],
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'min_order_amount' => $data['min_order_amount'],
            'max_discount_amount' => $data['discount_type'] === 'percent' ? ($data['max_discount_amount'] ?? null) : null,
            'usage_limit' => $data['usage_limit'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => (bool) $data['is_active'],
        ]);

        return redirect()
            ->route('admin.coupons.index')
            ->with('ok', "Đã cập nhật mã giảm giá \"{$coupon->code}\" thành công.");
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('ok', "Đã xóa mã giảm giá \"{$code}\".");
    }
}
