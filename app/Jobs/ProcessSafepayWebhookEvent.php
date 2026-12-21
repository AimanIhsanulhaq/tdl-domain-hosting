<?php

namespace App\Jobs;

use App\Services\Payments\PaymentAutomationService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessSafepayWebhookEvent implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 75;

    public int $uniqueFor = 600;

    public function __construct(public readonly int $eventId) {}

    public function uniqueId(): string
    {
        return (string) $this->eventId;
    }

    public function handle(PaymentAutomationService $automation): void
    {
        $automation->processWebhook($this->eventId);
    }
}
