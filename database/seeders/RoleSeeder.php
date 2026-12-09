<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'super_admin',
            'admin',
            'agent',
            'customer',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $permissions = [
            'view_admin_dashboard',
            'manage_products',
            'manage_inventory',
            'manage_orders',
            'manage_customers',
            'support_customers',
            'manage_roles',
            'manage_permissions',
            'manage_store_settings',
            'manage_reservations',
            'view_audit_logs',
            'suspend_users',
            'issue_refunds',
            'view_own_orders',
            'manage_own_profile',
            'manage_own_addresses',
            'place_orders',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'web']);
        }

        Role::findByName('super_admin', 'web')->syncPermissions(Permission::all());
        Role::findByName('admin', 'web')->givePermissionTo([
            'view_admin_dashboard',
            'manage_products',
            'manage_inventory',
            'manage_orders',
            'manage_customers',
            'support_customers',
            'manage_reservations',
            'view_own_orders',
            'manage_own_profile',
            'manage_own_addresses',
            'place_orders',
        ]);

        Role::findByName('agent', 'web')->givePermissionTo([
            'support_customers',
            'manage_own_profile',
            'view_own_orders',
        ]);

        Role::findByName('customer', 'web')->givePermissionTo([
            'view_own_orders',
            'manage_own_profile',
            'manage_own_addresses',
            'place_orders',
        ]);
    }
}
