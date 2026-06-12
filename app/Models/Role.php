<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    /**
     * 属于该角色的用户
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    /**
     * 该角色拥有的权限
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /**
     * 给角色分配权限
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
     * 移除角色的某个权限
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
     * 同步角色的权限（覆盖）
     */
    public function syncPermissions(array $permissions): self
    {
        $ids = Permission::whereIn('slug', $permissions)->pluck('id');
        $this->permissions()->sync($ids);
        return $this;
    }

    /**
     * 检查角色是否拥有某个权限
     */
    public function hasPermissionTo(string $slug): bool
    {
        return $this->permissions()->where('slug', $slug)->exists();
    }
}
