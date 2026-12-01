<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Facades\Hash;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', 'exists:roles,name,guard_name,web'],
            'verification' => ['nullable', 'in:verified,pending'],
        ]);

        $users = User::query()
            ->with('roles')
            ->when(
                $filters['search'] ?? null,
                function ($query, string $search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
                }
            )
            ->when(
                $filters['role'] ?? null,
                fn ($query, string $role) => $query->whereHas(
                    'roles',
                    fn ($roles) => $roles->where('name', $role)
                )
            )
            ->when(
                $filters['verification'] ?? null,
                function ($query, string $verification) {
                    if ($verification === 'verified') {
                        $query->whereNotNull('email_verified_at');
                    } else {
                        $query->whereNull('email_verified_at');
                    }
                }
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $statistics = [
            'total' => User::count(),
            'customers' => User::role('customer')->count(),
            'staff' => User::role(['admin', 'support-staff'])->count(),
            'unverified' => User::whereNull('email_verified_at')->count(),

            'super_admins' => User::role('super-admin')->count(),
            'admins' => User::role('admin')->count(),
            'support_staff' => User::role('support-staff')->count(),
        ];

        $roles = [
            'super-admin' => 'Super Admin',
            'admin' => 'Admin',
            'support-staff' => 'Support Staff',
            'customer' => 'Customer',
        ];

        return view('admin.users.index', compact(
            'users',
            'statistics',
            'roles',
            'filters'
        ));
    }

    public function create(): View
    {
        $actor = auth()->user();

        // A regular admin cannot grant the admin role.
        $roles = $actor->hasRole('super-admin')
            ? [
                'admin' => 'Admin',
                'support-staff' => 'Support Staff',
                'customer' => 'Customer',
            ]
            : [
                'support-staff' => 'Support Staff',
                'customer' => 'Customer',
            ];

        return view('admin.users.create', compact('roles'));
    }

    public function store(
        Request $request,
        AuditLogger $auditLogger
    ): RedirectResponse {
        $actor = $request->user();

        // A regular admin cannot create another admin or a super-admin.
        $assignableRoles = $actor->hasRole('super-admin')
            ? ['admin', 'support-staff', 'customer']
            : ['support-staff', 'customer'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'role' => ['required', 'string', Rule::in($assignableRoles)],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        DB::transaction(function () use (
            $validated,
            $auditLogger,
            $actor
        ): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);

            $user->assignRole($validated['role']);

            $auditLogger->log(
                event: 'user.created',
                description: 'A user account was created.',
                subject: $user,
                properties: [
                    'assigned_role' => $validated['role'],
                ],
                actorId: $actor->id,
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'User account created successfully.');
    }
   
    public function show(User $user): View
    {
        $this->authorizeUserManagement($user);

        $user->load('roles');

        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $this->authorizeUserManagement($user);

        $actor = request()->user();

        $roles = $actor->hasRole('super-admin')
            ? [
                'admin' => 'Admin',
                'support-staff' => 'Support Staff',
                'customer' => 'Customer',
            ]
            : [
                'support-staff' => 'Support Staff',
                'customer' => 'Customer',
            ];

        $user->load('roles');

        return view('admin.users.edit', compact('user', 'roles'));
    }

    public function update(
        Request $request,
        User $user,
        AuditLogger $auditLogger
    ): RedirectResponse {
        $this->authorizeUserManagement($user);

        $actor = $request->user();

        $assignableRoles = $actor->hasRole('super-admin')
            ? ['admin', 'support-staff', 'customer']
            : ['support-staff', 'customer'];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', 'string', Rule::in($assignableRoles)],
        ]);

        // Capture the original state before making changes.
        $originalName = $user->name;
        $originalEmail = $user->email;
        $originalRoles = $user->roles()->pluck('name')->all();

        $oldRole = count($originalRoles) === 1
            ? $originalRoles[0]
            : null;

        DB::transaction(function () use (
            $user,
            $validated,
            $auditLogger,
            $actor,
            $originalName,
            $originalEmail,
            $oldRole
        ): void {
            $emailChanged = $originalEmail !== $validated['email'];
            $roleChanged = $oldRole !== $validated['role'];
            $nameChanged = $originalName !== $validated['name'];

            $changedFields = [];

            if ($nameChanged) {
                $changedFields[] = 'name';
            }

            if ($emailChanged) {
                $changedFields[] = 'email';
            }

            if ($roleChanged) {
                $changedFields[] = 'role';
            }

            $user->name = $validated['name'];
            $user->email = $validated['email'];

            // A changed email must be verified again.
            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            $user->syncRoles([$validated['role']]);

            $auditLogger->log(
                event: 'user.updated',
                description: 'A user account was updated.',
                subject: $user,
                properties: [
                    'changed_fields' => $changedFields,
                    'previous_role' => $oldRole,
                    'new_role' => $validated['role'],
                    'email_changed' => $emailChanged,
                    'email_verification_reset' => $emailChanged,
                ],
                actorId: $actor->id,
            );
        });

        return redirect()
            ->route('admin.users.show', $user)
            ->with('success', 'User account updated successfully.');
    }

    /**
     * Restrict which accounts can be viewed or managed through this workflow.
     */
    private function authorizeUserManagement(User $target): void
    {
        $actor = request()->user();

        abort_unless(
            $actor->can('users.manage'),
            403,
            'You are not authorized to manage user accounts.'
        );

        // No user may change their own role through this workflow.
        abort_if(
            $actor->is($target),
            403,
            'You cannot manage your own account through User Management.'
        );

        // Protect every Super Admin account from this workflow.
        abort_if(
            $target->hasRole('super-admin'),
            403,
            'Super Admin accounts are protected.'
        );

        // Only Super Admins can manage ordinary Admin accounts.
        abort_if(
            $target->hasRole('admin') && ! $actor->hasRole('super-admin'),
            403,
            'You are not authorized to manage this account.'
        );
    }

}