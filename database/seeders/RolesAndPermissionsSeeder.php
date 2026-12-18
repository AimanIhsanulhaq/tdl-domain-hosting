<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            // Dashboard
            'dashboard.view',

            // Customer management
            'customers.view',
            'customers.manage',

            // Domain management
            'domains.view-own',
            'domains.view',
            'domains.manage',

            // Orders
            'orders.view-own',
            'orders.view',
            'orders.manage',

            // Invoices
            'invoices.view-own',
            'invoices.view',
            'invoices.manage',

            // Hosting
            'hosting.view-own',
            'hosting.view',
            'hosting.manage',

            // Support
            'support.create-own',
            'support.view',
            'support.manage',

            // Administration
            'users.manage',
            'roles.manage',
            'settings.manage',
            'audit-logs.view',

            //Payments
            'payments.view-own',
            'payments.view',
            'payments.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);

        $support = Role::firstOrCreate([
            'name' => 'support-staff',
            'guard_name' => 'web',
        ]);

        $customer = Role::firstOrCreate([
            'name' => 'customer',
            'guard_name' => 'web',
        ]);

        // Routine administration.
        $admin->syncPermissions([
            'dashboard.view',
            'customers.view',
            'customers.manage',
            'domains.view',
            'domains.manage',
            'orders.view',
            'orders.manage',
            'invoices.view',
            'invoices.manage',
            'hosting.view',
            'hosting.manage',
            'support.view',
            'support.manage',
            'audit-logs.view',
            'users.manage',
            'payments.view',
            'payments.manage',
        ]);

        // Support staff should not receive financial or system administration access.
        $support->syncPermissions([
            'dashboard.view',
            'customers.view',
            'domains.view',
            'orders.view',
            'invoices.view',
            'hosting.view',
            'support.view',
            'support.manage',
        ]);

        // Customers receive only their own-resource permissions.
        $customer->syncPermissions([
            'dashboard.view',
            'domains.view-own',
            'orders.view-own',
            'invoices.view-own',
            'hosting.view-own',
            'support.create-own',
            'payments.view-own',
        ]);

        // Super-admin bypass will be implemented in the authorization layer.
        // Assigning all permissions also makes permission listings explicit.
        $superAdmin->syncPermissions(
            Permission::where('guard_name', 'web')->get()
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
