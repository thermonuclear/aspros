<?php

namespace App\Listeners;

use App\Events\OrderConfirmed;
use App\Jobs\ExportOrderJob;

class ExportOrderListener
{
    public function handle(OrderConfirmed $event): void
    {
        ExportOrderJob::dispatch($event->order)->onQueue('exports');
    }
}
