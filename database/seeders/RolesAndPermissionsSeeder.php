<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public const array PERMISSIONS = [
        'media.view',
        'media.upload',
        'media.edit',
        'media.delete',
        'media.force-delete',
        'gallery.manage',
        'gallery.publish',
        'content.manage',
        'settings.manage',
        'bookings.manage',
        'livestream.manage',
    ];

    public const array ROLES = [
        'admin' => self::PERMISSIONS,
        'editor' => [
            'media.view', 'media.upload', 'media.edit', 'media.delete',
            'gallery.manage', 'gallery.publish', 'content.manage',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // Model events may be muted (WithoutModelEvents), so refresh explicitly.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::ROLES as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
