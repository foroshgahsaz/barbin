<?php

namespace App\Jobs;

use App\Services\Messengers\OutboundReceiptMessengerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendOutboundReceiptMessengerJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $receiptId,
        public int $userId,
    ) {}

    public function handle(OutboundReceiptMessengerService $service): void
    {
        $service->deliver($this->receiptId, $this->userId);
    }
}