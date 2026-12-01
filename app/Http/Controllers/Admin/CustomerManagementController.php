<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ActivityLog;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerManagementController extends Controller
{
    /**
     * Display customers with search, filters, and statistics.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'verification' => [
                'nullable',
                Rule::in(['verified', 'pending']),
            ],
            'status' => [
                'nullable',
                Rule::in(['active', 'suspended']),
            ],
        ]);

        // Start with customers only.
        // Administrators and support staff are excluded.
        $customersQuery = User::query()
            ->role('customer');

        // Search by customer name or email.
        $customersQuery->when(
            $filters['search'] ?? null,
            function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            }
        );

        // Filter by email verification.
        $customersQuery->when(
            $filters['verification'] ?? null,
            function ($query, string $verification): void {
                if ($verification === 'verified') {
                    $query->whereNotNull('email_verified_at');
                } else {
                    $query->whereNull('email_verified_at');
                }
            }
        );

        // Filter by account status.
        $customersQuery->when(
            $filters['status'] ?? null,
            fn ($query, string $status) =>
                $query->where('account_status', $status)
        );

        $customers = $customersQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Statistics always describe all customers,
        // regardless of the currently selected filters.
        $customerBaseQuery = User::role('customer');

        $statistics = [
            'total' => (clone $customerBaseQuery)->count(),

            'active' => (clone $customerBaseQuery)
                ->where('account_status', 'active')
                ->count(),

            'suspended' => (clone $customerBaseQuery)
                ->where('account_status', 'suspended')
                ->count(),

            'unverified' => (clone $customerBaseQuery)
                ->whereNull('email_verified_at')
                ->count(),
        ];

        return view('admin.customers.index', [
            'customers' => $customers,
            'statistics' => $statistics,
            'filters' => $filters,
        ]);
    }
    
    /**
     * Display a single customer's profile and activity timeline.
     */
    public function show(User $user): View
    {
        // Only customer accounts may be viewed in this module.
        abort_unless($user->hasRole('customer'), 404);

        // Retrieve audit events directly associated with this customer.
        $activities = ActivityLog::query()
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->getKey())
            ->with('actor:id,name,email')
            ->latest('created_at')
            ->latest('id')
            ->paginate(10, ['*'], 'activity_page')
            ->withQueryString();

        return view('admin.customers.show', [
            'customer' => $user,
            'activities' => $activities,
        ]);
    }

    /**
     * Suspend or restore a customer account.
     */
    public function updateStatus(
        Request $request,
        User $user,
        AuditLogger $auditLogger
    )
    {
        // Only customer accounts can be managed here.
        abort_unless($user->hasRole('customer'), 404);

        // Never change a privileged account through this module.
        abort_if(
            $user->hasAnyRole(['super-admin', 'admin', 'support-staff']),
            403,
            'Privileged accounts cannot be changed through Customer Management.'
        );

        $validated = $request->validate([
            'status' => ['required', 'string', \Illuminate\Validation\Rule::in(['active', 'suspended'])],
        ]);

        $newStatus = $validated['status'];
        $previousStatus = $user->account_status;

        // Avoid duplicate updates and duplicate audit entries.
        if ($previousStatus === $newStatus) {
            return back()->with('status', 'The customer already has this account status.');
        }

        DB::transaction(function () use (
            $user,
            $newStatus,
            $previousStatus,
            $auditLogger
        ): void {
            $user->account_status = $newStatus;
            $user->save();

            $isSuspending = $newStatus === 'suspended';

            $auditLogger->log(
                $isSuspending ? 'customer.suspended' : 'customer.restored',
                $isSuspending
                    ? "Customer account suspended: {$user->name} ({$user->email})"
                    : "Customer account restored: {$user->name} ({$user->email})",
                $user,
                [
                    'previous_status' => $previousStatus,
                    'new_status' => $newStatus,
                ]
            );
        });

        return redirect()
            ->route('admin.customers.show', $user)
            ->with(
                'status',
                $newStatus === 'suspended'
                    ? 'Customer account suspended successfully.'
                    : 'Customer account restored successfully.'
            );
    }


}
