<?php

namespace App\Jobs;

use App\Services\Inventory\InventoryService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExpireInventoryReservations implements ShouldQueue
{
    use Queueable;

    public function handle(InventoryService $inventory): void
    {
        $inventory->releaseExpiredReservations();
    }
}
