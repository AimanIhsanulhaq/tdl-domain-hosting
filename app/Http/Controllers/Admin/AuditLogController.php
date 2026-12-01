<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Display searchable, filterable audit logs.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'event' => ['nullable', 'string', 'max:100'],
            'actor' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:from',
            ],
        ]);

        $logs = ActivityLog::query()
            ->with('actor')
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {

                    $fuzzySearch = '%' . str_replace([' ', '.', '_'], '%', $search) . '%';

                    $query->where(function (Builder $query) use ($search, $fuzzySearch) {
                        $query->where('description', 'like', "%{$search}%")
                            ->orWhere('event', 'like', "%{$fuzzySearch}%")
                            ->orWhereHas('actor', function (Builder $actorQuery) use ($search) {
                                $actorQuery->where('name', 'like', "%{$search}%")
                                    ->orWhere('email', 'like', "%{$search}%");
                            });
                    });
                }
            )
            ->when(
                $filters['event'] ?? null,
                fn (Builder $query, string $event) => $query->where('event', $event)
            )
            ->when(
                $filters['actor'] ?? null,
                fn (Builder $query, int $actorId) => $query->where('actor_id', $actorId)
            )
            ->when(
                $filters['from'] ?? null,
                fn (Builder $query, string $from) => $query->whereDate('created_at', '>=', $from)
            )
            ->when(
                $filters['to'] ?? null,
                fn (Builder $query, string $to) => $query->whereDate('created_at', '<=', $to)
            )
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $events = ActivityLog::query()
            ->select('event')
            ->distinct()
            ->orderBy('event')
            ->pluck('event');

        $actors = \App\Models\User::query()
            ->whereIn(
                'id',
                ActivityLog::query()
                    ->whereNotNull('actor_id')
                    ->select('actor_id')
                    ->distinct()
            )
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $statistics = [
            'total' => ActivityLog::count(),
            'today' => ActivityLog::whereDate('created_at', today())->count(),
            'user_created' => ActivityLog::where('event', 'user.created')->count(),
            'user_updated' => ActivityLog::where('event', 'user.updated')->count(),
        ];

        return view('admin.audit-logs.index', compact(
            'logs',
            'filters',
            'events',
            'actors',
            'statistics'
        ));
    }

    /**
     * Display a single audit record.
     */
    public function show(ActivityLog $activityLog): View
    {
        $activityLog->load(['actor', 'subject']);

        return view('admin.audit-logs.show', compact('activityLog'));
    }
}

