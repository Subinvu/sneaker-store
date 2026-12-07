<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Sneaker;
use App\Models\SneakerVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalRevenue = (int) Order::where('order_status', '!=', 'cancelled')->sum('total_amount');
        $totalOrders = Order::count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $totalSneakers = Sneaker::count();
        $trashedSneakers = Sneaker::onlyTrashed()->count();
        $totalCustomers = User::where('role', 'customer')->count();

        // Top 5 sản phẩm bán chạy (SQL Aggregate JOIN + GROUP BY - Chương 5 / Lab 5)
        $topSneakers = DB::table('sneakers as s')
            ->join('order_items as oi', 's.id', '=', 'oi.sneaker_id')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.order_status', '!=', 'cancelled')
            ->select(
                's.id',
                's.name',
                's.style_code',
                DB::raw('SUM(oi.quantity) as total_sold'),
                DB::raw('SUM(oi.line_total) as total_revenue')
            )
            ->groupBy('s.id', 's.name', 's.style_code')
            ->orderByDesc('total_sold')
            ->limit(5)
            ->get();

        // Biến thể sắp hết hàng (stock <= 3) - Eager Loading chống N+1
        $lowStockVariants = SneakerVariant::with(['sneaker', 'color', 'size'])
            ->where('stock', '<=', 3)
            ->orderBy('stock')
            ->limit(6)
            ->get();

        // 5 đơn hàng gần nhất
        $recentOrders = Order::with('user')
            ->withCount('items')
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', compact(
            'totalRevenue',
            'totalOrders',
            'pendingOrders',
            'totalSneakers',
            'trashedSneakers',
            'totalCustomers',
            'topSneakers',
            'lowStockVariants',
            'recentOrders'
        ));
    }
}
