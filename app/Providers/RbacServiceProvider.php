<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class RbacServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Blade 指令: @role('admin') ... @endrole
        Blade::if('role', function (string|array $roles) {
            $user = auth()->user();
            if (!$user) {
                return false;
            }
            if ($user->isSuperAdmin()) {
                return true;
            }
            if (is_array($roles)) {
                return $user->hasAnyRole($roles);
            }
            return $user->hasRole($roles);
        });

        // Blade 指令: @permission('create-post') ... @endpermission
        Blade::if('permission', function (string|array $permissions) {
            $user = auth()->user();
            if (!$user) {
                return false;
            }
            if ($user->isSuperAdmin()) {
                return true;
            }
            if (is_array($permissions)) {
                return $user->hasAnyPermission($permissions);
            }
            return $user->hasPermissionTo($permissions);
        });

        // Blade 指令: @superadmin ... @endsuperadmin
        Blade::if('superadmin', function () {
            $user = auth()->user();
            return $user && $user->isSuperAdmin();
        });
    }
}
