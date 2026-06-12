<?php

namespace App\Traits;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Support\Collection;

trait HasRoles
{
    /**
     * 用户拥有的角色
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    /**
     * 用户直接拥有的权限（不通过角色）
     */
    public function permissions()
    {
        return $this->belongsToMany(Permission::class);
    }

    // ==================== 角色相关 ====================

    /**
     * 给用户分配一个或多个角色
     *
     * @param string|array|Role|Collection $roles
     */
    public function assignRole(string|array|Role|Collection $roles): self
    {
        if (is_string($roles)) {
            $roles = Role::where('slug', $roles)->firstOrFail();
        }

        if ($roles instanceof Role) {
            $roles = [$roles->id];
        }

        if (is_array($roles) && count($roles) > 0 && !is_numeric($roles[0]) && !($roles[0] instanceof Role)) {
            $roles = Role::whereIn('slug', $roles)->get();
        }

        if ($roles instanceof Collection && $roles->first() instanceof Role) {
            $roles = $roles->pluck('id')->toArray();
        }

        $this->roles()->syncWithoutDetaching((array) $roles);

        return $this;
    }

    /**
     * 移除用户的某个角色
     */
    public function removeRole(string|Role $role): self
    {
        if (is_string($role)) {
            $role = Role::where('slug', $role)->firstOrFail();
        }

        $this->roles()->detach($role);
        return $this;
    }

    /**
     * 同步用户角色（覆盖原有角色）
     */
    public function syncRoles(array $roleSlugs): self
    {
        $ids = Role::whereIn('slug', $roleSlugs)->pluck('id');
        $this->roles()->sync($ids);
        return $this;
    }

    /**
     * 检查用户是否拥有某个角色
     */
    public function hasRole(string|array $slug): bool
    {
        if (is_array($slug)) {
            return $this->roles()->whereIn('slug', $slug)->exists();
        }

        return $this->roles()->where('slug', $slug)->exists();
    }

    /**
     * 检查用户是否拥有任一角色
     */
    public function hasAnyRole(array $slugs): bool
    {
        return $this->roles()->whereIn('slug', $slugs)->exists();
    }

    /**
     * 检查用户是否拥有所有指定角色
     */
    public function hasAllRoles(array $slugs): bool
    {
        $userSlugs = $this->roles()->pluck('slug')->toArray();
        return empty(array_diff($slugs, $userSlugs));
    }

    /**
     * 获取用户所有角色标识
     */
    public function getRoleSlugs(): array
    {
        return $this->roles()->pluck('slug')->toArray();
    }

    // ==================== 权限相关 ====================

    /**
     * 给用户直接分配权限
     */
    public function givePermissionTo(string|array|Permission $permission): self
    {
        if (is_string($permission)) {
            $permission = Permission::where('slug', $permission)->firstOrFail();
        }

        if (is_array($permission)) {
            $permissions = Permission::whereIn('slug', $permission)->get();
            $this->permissions()->syncWithoutDetaching($permissions);
            return $this;
        }

        $this->permissions()->syncWithoutDetaching([$permission->id]);
        return $this;
    }

    /**
     * 移除用户直接拥有的权限
     */
    public function revokePermissionTo(string|Permission $permission): self
    {
        if (is_string($permission)) {
            $permission = Permission::where('slug', $permission)->firstOrFail();
        }

        $this->permissions()->detach($permission);
        return $this;
    }

    /**
     * 检查用户是否拥有某个权限（含通过角色继承的权限）
     */
    public function hasPermissionTo(string $slug): bool
    {
        // 先检查直接分配的权限
        if ($this->permissions()->where('slug', $slug)->exists()) {
            return true;
        }

        // 再检查通过角色继承的权限
        return $this->hasPermissionThroughRole($slug);
    }

    /**
     * 检查用户是否通过角色拥有某个权限
     */
    protected function hasPermissionThroughRole(string $slug): bool
    {
        foreach ($this->roles as $role) {
            if ($role->hasPermissionTo($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 检查用户是否拥有任一权限
     */
    public function hasAnyPermission(array $slugs): bool
    {
        foreach ($slugs as $slug) {
            if ($this->hasPermissionTo($slug)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 检查用户是否拥有所有指定权限
     */
    public function hasAllPermissions(array $slugs): bool
    {
        foreach ($slugs as $slug) {
            if (!$this->hasPermissionTo($slug)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 获取用户所有权限标识（直接分配 + 通过角色继承）
     */
    public function getAllPermissionSlugs(): array
    {
        $directPermissions = $this->permissions()->pluck('slug');

        $rolePermissions = Permission::whereHas('roles', function ($query) {
            $query->whereIn('roles.id', $this->roles()->pluck('roles.id'));
        })->pluck('slug');

        return $directPermissions->merge($rolePermissions)->unique()->values()->toArray();
    }

    /**
     * 获取用户所有权限（直接分配 + 通过角色继承）
     */
    public function getAllPermissions(): Collection
    {
        $roleIds = $this->roles()->pluck('roles.id');

        $directIds = $this->permissions()->pluck('permissions.id');

        $rolePermissionIds = Permission::whereHas('roles', function ($query) use ($roleIds) {
            $query->whereIn('roles.id', $roleIds);
        })->pluck('permissions.id');

        return Permission::whereIn('id', $directIds->merge($rolePermissionIds)->unique())->get();
    }

    // ==================== 超级管理员 ====================

    /**
     * 是否为超级管理员
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super-admin');
    }
}
