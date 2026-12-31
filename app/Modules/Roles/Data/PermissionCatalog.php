<?php

namespace App\Modules\Roles\Data;

class PermissionCatalog
{
    /** @return array<int, array{slug:string,name:string,group:string}> */
    public static function all(): array
    {
        $defs = [
            ['reservations.view', 'View reservations', 'reservations'],
            ['reservations.create', 'Create reservations', 'reservations'],
            ['reservations.edit', 'Edit reservations', 'reservations'],
            ['reservations.cancel', 'Cancel reservations', 'reservations'],
            ['reservations.checkin', 'Check in guests', 'front_desk'],
            ['reservations.checkout', 'Check out guests', 'front_desk'],
            ['rooms.view', 'View rooms', 'rooms'],
            ['rooms.manage', 'Manage rooms & room types', 'rooms'],
            ['rates.manage', 'Manage room rates', 'rates'],
            ['inventory.manage', 'Change room inventory', 'inventory'],
            ['billing.view', 'View billing & folios', 'billing'],
            ['invoices.generate', 'Generate invoices', 'billing'],
            ['payments.record', 'Record payments', 'billing'],
            ['refunds.approve', 'Approve refunds', 'billing'],
            ['reports.financial.view', 'View financial reports', 'reports'],
            ['reports.view', 'View operational reports', 'reports'],
            ['guests.view', 'View guest information', 'guests'],
            ['guests.manage', 'Manage guests', 'guests'],
            ['expenses.manage', 'Manage expenses', 'expenses'],
            ['expenses.approve', 'Approve expenses', 'expenses'],
            ['housekeeping.manage', 'Manage housekeeping', 'housekeeping'],
            ['housekeeping.update', 'Update housekeeping tasks', 'housekeeping'],
            ['maintenance.manage', 'Manage maintenance', 'maintenance'],
            ['restaurant.manage', 'Manage restaurant POS', 'restaurant'],
            ['restaurant.post_to_room', 'Post restaurant charges to rooms', 'restaurant'],
            ['users.manage', 'Manage employees & roles', 'admin'],
            ['settings.manage', 'Access settings', 'admin'],
            ['audit.view', 'View audit logs', 'admin'],
            ['channelmanager.manage', 'Manage channel manager', 'integrations'],
            ['subscriptions.manage', 'Manage subscriptions (SaaS)', 'saas'],
            ['tenants.manage', 'Manage tenants (SaaS)', 'saas'],
        ];

        return array_map(fn ($d) => ['slug' => $d[0], 'name' => $d[1], 'group' => $d[2]], $defs);
    }

    /** @return array<string, string[]> role slug => permission slugs */
    public static function systemRoles(): array
    {
        $all = array_column(self::all(), 'slug');
        $pms = array_values(array_filter($all, fn ($s) => ! str_ends_with($s, '.manage') || $s !== 'subscriptions.manage'));
        $pms = array_values(array_filter($pms, fn ($s) => $s !== 'subscriptions.manage' && $s !== 'tenants.manage'));

        return [
            'hotel_owner' => $all,
            'general_manager' => $pms,
            'hotel_manager' => $pms,
            'front_office_manager' => [
                'reservations.view', 'reservations.create', 'reservations.edit', 'reservations.cancel',
                'reservations.checkin', 'reservations.checkout', 'rooms.view', 'guests.view', 'guests.manage',
                'billing.view', 'payments.record', 'invoices.generate', 'housekeeping.update', 'maintenance.manage',
                'reports.view', 'channelmanager.manage',
            ],
            'receptionist' => [
                'reservations.view', 'reservations.create', 'reservations.edit', 'reservations.checkin',
                'reservations.checkout', 'rooms.view', 'guests.view', 'guests.manage', 'payments.record',
                'housekeeping.update',
            ],
            'cashier' => ['billing.view', 'payments.record', 'invoices.generate', 'reservations.view'],
            'accountant' => [
                'billing.view', 'invoices.generate', 'payments.record', 'refunds.approve', 'expenses.manage',
                'expenses.approve', 'reports.financial.view', 'reports.view', 'audit.view',
            ],
            'housekeeping_supervisor' => ['rooms.view', 'housekeeping.manage', 'housekeeping.update'],
            'housekeeping_staff' => ['rooms.view', 'housekeeping.update'],
            'maintenance_staff' => ['rooms.view', 'maintenance.manage'],
            'restaurant_manager' => ['restaurant.manage', 'restaurant.post_to_room', 'billing.view'],
            'restaurant_cashier' => ['restaurant.manage', 'billing.view'],
            'auditor' => [
                'reservations.view', 'rooms.view', 'billing.view', 'reports.view', 'reports.financial.view',
                'guests.view', 'audit.view', 'expenses.manage',
            ],
        ];
    }

    public static function roleNames(): array
    {
        return [
            'hotel_owner' => 'Hotel Owner',
            'general_manager' => 'General Manager',
            'hotel_manager' => 'Hotel Manager',
            'front_office_manager' => 'Front Office Manager',
            'receptionist' => 'Receptionist',
            'cashier' => 'Cashier',
            'accountant' => 'Accountant',
            'housekeeping_supervisor' => 'Housekeeping Supervisor',
            'housekeeping_staff' => 'Housekeeping Staff',
            'maintenance_staff' => 'Maintenance Staff',
            'restaurant_manager' => 'Restaurant Manager',
            'restaurant_cashier' => 'Restaurant Cashier',
            'auditor' => 'Auditor',
        ];
    }
}
