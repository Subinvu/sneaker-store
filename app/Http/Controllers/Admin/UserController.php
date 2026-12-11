<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $kw = trim((string) $request->query('kw', ''));
        $likeKw = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kw).'%';
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $users = User::query()
            ->withCount(['orders', 'reviews'])
            ->withSum(['orders as total_spent' => fn ($query) => $query->where('order_status', '!=', 'cancelled')], 'total_amount')
            ->when($kw !== '', function ($query) use ($likeKw) {
                $query->where(function ($sub) use ($likeKw) {
                    $sub->whereRaw("name LIKE ? ESCAPE '!'", [$likeKw])
                        ->orWhereRaw("email LIKE ? ESCAPE '!'", [$likeKw])
                        ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$likeKw]);
                });
            })
            ->when(in_array($role, ['admin', 'customer'], true), fn ($query) => $query->where('role', $role))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'locked', fn ($query) => $query->where('is_active', false))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'kw', 'role', 'status'));
    }

    public function toggleStatus(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->id === $request->user()?->id) {
            $errorMessage = 'Bạn không thể tự khóa tài khoản quản trị đang đăng nhập.';

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $errorMessage,
                ], 422);
            }

            return redirect()
                ->route('admin.users.index')
                ->with('error', $errorMessage);
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $message = $user->is_active
            ? "Đã mở khóa tài khoản \"{$user->name}\"."
            : "Đã khóa tài khoản \"{$user->name}\".";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $user->id,
                'is_active' => $user->is_active,
                'message' => $message,
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('ok', $message);
    }
}
