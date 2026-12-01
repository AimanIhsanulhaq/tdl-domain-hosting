<?php

namespace App\Jobs;

use App\Services\DynadotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class CheckDomainAvailability implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Maximum attempts before the job is marked as failed.
     */
    public int $tries = 3;

    /**
     * Maximum execution time for one attempt.
     */
    public int $timeout = 60;

    /**
     * How long to retain search progress and results.
     */
    private const STATUS_TTL_MINUTES = 10;

    public function __construct(
        public string $domainName,
        public string $searchId,
        public ?string $requestedExtension = null,
    ) {}

    /**
     * Prevent concurrent Dynadot API jobs.
     *
     * This is useful when the Dynadot account permits only
     * one concurrent API request thread.
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('dynadot-api'))
                ->releaseAfter(2)
                ->expireAfter(65),
        ];
    }

    /**
     * Retry failed API attempts with a short delay.
     */
    public function backoff(): array
    {
        return [5, 15];
    }

    /**
     * Execute the availability search.
     */
    public function handle(DynadotService $dynadot): void
    {
        $statusKey = $this->statusCacheKey();

        Cache::put($statusKey, [
            'status' => 'processing',
            'domain' => $this->domainName,
            'results' => null,
            'message' => null,
        ], now()->addMinutes(self::STATUS_TTL_MINUTES));

        try {
            $results = $dynadot->checkAvailability(
                $this->domainName,
                $this->requestedExtension
            );

            Cache::put($statusKey, [
                'status' => 'completed',
                'domain' => $this->domainName,
                'results' => $results,
                'message' => null,
            ], now()->addMinutes(self::STATUS_TTL_MINUTES));
        } catch (Throwable $exception) {
            Log::warning('Domnex domain search attempt failed.', [
                'search_id' => $this->searchId,
                'domain' => $this->domainName,
                'exception' => $exception::class,
                'attempt' => $this->attempts(),
            ]);

            throw $exception;
        }
    }

    /**
     * Store a final failed status after all attempts are exhausted.
     */
    public function failed(?Throwable $exception): void
    {
        Cache::put($this->statusCacheKey(), [
            'status' => 'failed',
            'domain' => $this->domainName,
            'results' => null,
            'message' => 'We could not complete your domain search. Please try again.',
        ], now()->addMinutes(self::STATUS_TTL_MINUTES));

        Log::error('Domnex domain search job failed permanently.', [
            'search_id' => $this->searchId,
            'domain' => $this->domainName,
            'exception' => $exception?->getMessage(),
        ]);
    }

    /**
     * Use a unique cache key for each search request.
     */
    private function statusCacheKey(): string
    {
        return 'domnex:domain-search:'.$this->searchId;
    }
}
