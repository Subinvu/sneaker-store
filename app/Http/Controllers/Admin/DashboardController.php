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
    public const VIP_MIN_SPENT = 3000000;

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

        // Biến thể sắp hết hàng (stock <= 3), loại bỏ sản phẩm đã xóa mềm
        $allLowStockVariants = SneakerVariant::with(['sneaker', 'color', 'size'])
            ->whereHas('sneaker')
            ->where('stock', '<=', 3)
            ->orderBy('stock')
            ->orderBy('sneaker_id')
            ->orderBy('size_id')
            ->get();

        $lowStockVariants = $allLowStockVariants->take(6);

        // 5 đơn hàng gần nhất
        $recentOrders = Order::with('user')
            ->withCount('items')
            ->latest('created_at')
            ->limit(5)
            ->get();

        // Doanh thu 14 ngày gần nhất (SUM(orders.total_amount) đồng bộ hoàn toàn với KPI Tổng doanh thu)
        $startDate = now()->subDays(13)->startOfDay();
        $dailyRows = DB::table('orders as o')
            ->where('o.order_status', '!=', 'cancelled')
            ->where('o.created_at', '>=', $startDate)
            ->select(
                DB::raw('DATE(o.created_at) as order_date'),
                DB::raw('SUM(o.total_amount) as daily_revenue'),
                DB::raw('COUNT(o.id) as orders_count')
            )
            ->groupBy(DB::raw('DATE(o.created_at)'))
            ->orderBy('order_date')
            ->get()
            ->keyBy('order_date');

        $revenueChartLabels = [];
        $revenueChartData = [];
        $revenueChartOrders = [];
        $revenue14DaysTotal = 0;

        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->format('Y-m-d');
            $row = $dailyRows->get($key);
            $rev = $row ? (int) $row->daily_revenue : 0;
            $ord = $row ? (int) $row->orders_count : 0;

            $revenueChartLabels[] = $day->format('d/m');
            $revenueChartData[] = $rev;
            $revenueChartOrders[] = $ord;
            $revenue14DaysTotal += $rev;
        }

        // [TV 3] 2. Khách hàng chi tiêu cao (GROUP BY + HAVING)
        $vipMinSpent = self::VIP_MIN_SPENT;
        $vipCustomers = DB::table('users as u')
            ->join('orders as o', 'u.id', '=', 'o.user_id')
            ->where('o.order_status', '!=', 'cancelled')
            ->select(
                'u.id',
                'u.name',
                'u.email',
                'u.phone',
                DB::raw('COUNT(o.id) as orders_count'),
                DB::raw('SUM(o.total_amount) as total_spent'),
                DB::raw('MAX(o.created_at) as last_order_at')
            )
            ->groupBy('u.id', 'u.name', 'u.email', 'u.phone')
            ->havingRaw('SUM(o.total_amount) >= ?', [$vipMinSpent])
            ->orderByDesc('total_spent')
            ->limit(8)
            ->get();

        // [TV 3] 3. Sản phẩm chưa từng bán (LEFT JOIN ... IS NULL)
        $soldSneakersSub = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.order_status', '!=', 'cancelled')
            ->select('oi.sneaker_id')
            ->distinct();

        $stockBySneakerSub = DB::table('sneaker_variants')
            ->select('sneaker_id', DB::raw('SUM(stock) as total_stock'))
            ->groupBy('sneaker_id');

        $unsoldBaseQuery = DB::table('sneakers as s')
            ->leftJoin('brands as b', 'b.id', '=', 's.brand_id')
            ->leftJoinSub($soldSneakersSub, 'sold', fn ($join) => $join->on('s.id', '=', 'sold.sneaker_id'))
            ->leftJoinSub($stockBySneakerSub, 'inv', fn ($join) => $join->on('s.id', '=', 'inv.sneaker_id'))
            ->whereNull('s.deleted_at')
            ->whereNull('sold.sneaker_id');

        $unsoldSneakersCount = (clone $unsoldBaseQuery)->count();

        $unsoldSneakers = $unsoldBaseQuery
            ->select(
                's.id',
                's.name',
                's.style_code',
                's.price',
                's.sale_price',
                's.status',
                'b.name as brand_name',
                DB::raw('COALESCE(inv.total_stock, 0) as total_stock')
            )
            ->orderBy('s.name')
            ->limit(8)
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
            'allLowStockVariants',
            'recentOrders',
            'revenueChartLabels',
            'revenueChartData',
            'revenueChartOrders',
            'revenue14DaysTotal',
            'vipMinSpent',
            'vipCustomers',
            'unsoldSneakers',
            'unsoldSneakersCount'
        ));
    }
}
