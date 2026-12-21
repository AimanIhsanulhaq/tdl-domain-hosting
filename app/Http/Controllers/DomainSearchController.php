<?php

namespace App\Http\Controllers;

use App\Jobs\CheckDomainAvailability;
use App\Services\DynadotService;
use App\Services\Commerce\PublicDomainResult;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DomainSearchController extends Controller
{
    /**
     * Start a domain availability search.
     */
    public function checkDomain(
        Request $request,
        DynadotService $dynadot
    ): JsonResponse {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:253'],
        ]);

        $input = strtolower(trim($validated['domain']));

        // Accept a domain pasted with a URL or www prefix.
        $input = preg_replace('#^https?://#i', '', $input) ?? $input;
        $input = preg_replace('#^www\.#i', '', $input) ?? $input;
        $input = explode('/', $input, 2)[0];
        $input = explode('?', $input, 2)[0];
        $input = explode('#', $input, 2)[0];
        $input = rtrim($input, '.');

        // Reject ports, credentials, IP addresses, and malformed hosts.
        if (
            str_contains($input, ':')
            || str_contains($input, '@')
            || filter_var($input, FILTER_VALIDATE_IP)
        ) {
            throw ValidationException::withMessages([
                'domain' => 'Please enter a valid domain name, such as example.com.',
            ]);
        }

        $parts = explode('.', $input);
        $requestedExtension = null;

        // If an extension is provided, separate it from the search name.
        if (count($parts) > 1) {
            $requestedExtension = array_pop($parts);
            $domainName = implode('.', $parts);
        } else {
            $domainName = $input;
        }

        // This search accepts a single domain label, not a subdomain.
        if (
            str_contains($domainName, '.')
            || ! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $domainName)
        ) {
            throw ValidationException::withMessages([
                'domain' => 'Enter a valid domain name, such as mybrand or mybrand.com.',
            ]);
        }

        if (
            $requestedExtension !== null
            && ! preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $requestedExtension)
        ) {
            throw ValidationException::withMessages([
                'domain' => 'Please enter a valid domain extension.',
            ]);
        }

        try {
            // Validate the complete search before dispatching a background job.
            $domains = $dynadot->buildDomains(
                $domainName,
                $requestedExtension
            );
        } catch (\InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'domain' => $exception->getMessage(),
            ]);
        }

        $searchId = (string) Str::uuid();

        $statusKey = $this->statusCacheKey($searchId);

        Cache::put($statusKey, [
            'status' => 'pending',
            'domain' => $input,
            'results' => null,
            'message' => null,
        ], now()->addMinutes(10));

        try {
            CheckDomainAvailability::dispatch(
                $domainName,
                $searchId,
                $requestedExtension
            );
        } catch (Throwable $exception) {
            Cache::put($statusKey, [
                'status' => 'failed',
                'domain' => $input,
                'results' => null,
                'message' => 'We could not start your search. Please try again.',
            ], now()->addMinutes(10));

            Log::error('Could not dispatch Domnex domain search.', [
                'search_id' => $searchId,
                'exception' => $exception::class,
            ]);

            return response()->json([
                'status' => 'failed',
                'message' => 'We could not start your domain search. Please try again.',
            ], 503);
        }

        return response()->json([
            'status' => 'pending',
            'search_id' => $searchId,
            'status_url' => route('domain-search.status', [
                'searchId' => $searchId,
            ]),
        ], 202);
    }

    /**
     * Retrieve the status and results of a previously started search.
     */
    public function domainSearchStatus(string $searchId): JsonResponse
    {
        if (! Str::isUuid($searchId)) {
            return response()->json([
                'message' => 'Invalid search ID.',
            ], 404);
        }

        $search = Cache::get($this->statusCacheKey($searchId));

        if (! is_array($search)) {
            return response()->json([
                'message' => 'This search has expired or could not be found. Please search again.',
            ], 404);
        }

        if (is_array($search['results'] ?? null)) {
            $search['results'] = PublicDomainResult::collection(
                $search['results']
            );
        }

        return response()->json($search);
    }

    /**
     * Build the cache key used by this controller and the queued job.
     */
    private function statusCacheKey(string $searchId): string
    {
        return 'domnex:domain-search:'.$searchId;
    }
}
