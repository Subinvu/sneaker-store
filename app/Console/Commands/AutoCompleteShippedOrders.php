<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class AutoCompleteShippedOrders extends Command
{
    protected $signature = 'orders:auto-complete {--days= : Số ngày kể từ khi bàn giao vận chuyển}';

    protected $description = 'Tự động hoàn tất các đơn hàng đang giao đã quá thời hạn giao hàng';

    public function handle(OrderService $orderService): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null && $daysOption !== ''
            ? max(0, (int) $daysOption)
            : max(0, (int) config('services.shipping.auto_complete_days', 7));

        $count = $orderService->autoCompleteShippedOrders($days);

        $this->info("Đã tự động hoàn tất {$count} đơn hàng đang giao quá {$days} ngày.");

        return self::SUCCESS;
    }
}
