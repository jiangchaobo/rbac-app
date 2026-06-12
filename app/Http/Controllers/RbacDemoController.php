<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RbacDemoController extends Controller
{
    /**
     * 公开页面 — 无需权限
     */
    public function publicPage(): JsonResponse
    {
        return response()->json([
            'message' => '这是公开页面，无需任何权限即可访问',
        ]);
    }

    /**
     * 需要登录的页面
     */
    public function dashboard(): JsonResponse
    {
        return response()->json([
            'message' => '欢迎回来，' . auth()->user()->name,
            'roles'       => auth()->user()->getRoleSlugs(),
            'permissions' => auth()->user()->getAllPermissionSlugs(),
        ]);
    }

    /**
     * 需要 admin 或 super-admin 角色
     * 路由中配置: middleware('role:admin,super-admin')
     */
    public function adminPanel(): JsonResponse
    {
        return response()->json([
            'message' => '您已进入管理面板（需要 admin 或 super-admin 角色）',
            'user'    => auth()->user()->name,
        ]);
    }

    /**
     * 需要 create-post 权限
     * 路由中配置: middleware('permission:create-post')
     */
    public function createPost(): JsonResponse
    {
        return response()->json([
            'message' => '您可以创建文章（需要 create-post 权限）',
            'user'    => auth()->user()->name,
        ]);
    }

    /**
     * 需要 delete-user 权限
     * 路由中配置: middleware('permission:delete-user')
     */
    public function deleteUser(): JsonResponse
    {
        return response()->json([
            'message' => '您可以删除用户（需要 delete-user 权限）',
            'user'    => auth()->user()->name,
        ]);
    }

    /**
     * 代码中手动检查权限的示例
     */
    public function conditionalAction(): JsonResponse
    {
        $user = auth()->user();
        $canPublish = $user->hasPermissionTo('publish-post');
        $canEdit    = $user->hasPermissionTo('edit-post');

        $message = '您拥有以下权限：';
        if ($canPublish) {
            $message .= ' [发布文章]';
        }
        if ($canEdit) {
            $message .= ' [编辑文章]';
        }
        if (!$canPublish && !$canEdit) {
            $message .= ' [无特殊权限]';
        }

        return response()->json([
            'message'       => $message,
            'user'          => $user->name,
            'roles'         => $user->getRoleSlugs(),
            'allPermissions'=> $user->getAllPermissionSlugs(),
        ]);
    }

    // ==================== RBAC 管理 API ====================

    /**
     * 获取所有角色
     */
    public function listRoles(): JsonResponse
    {
        return response()->json(Role::with('permissions')->get());
    }

    /**
     * 获取所有权限（按分组）
     */
    public function listPermissions(): JsonResponse
    {
        return response()->json(Permission::getByGroup());
    }

    /**
     * 给用户分配角色
     */
    public function assignRoleToUser(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'roles'   => 'required|array',
            'roles.*' => 'string|exists:roles,slug',
        ]);

        $user = User::findOrFail($request->user_id);
        $user->assignRole($request->roles);

        return response()->json([
            'message' => '角色分配成功',
            'user'    => $user->only(['id', 'name', 'email']),
            'roles'   => $user->getRoleSlugs(),
        ]);
    }

    /**
     * 给角色分配权限
     */
    public function assignPermissionToRole(Request $request): JsonResponse
    {
        $request->validate([
            'role_slug'   => 'required|exists:roles,slug',
            'permissions' => 'required|array',
            'permissions.*' => 'string|exists:permissions,slug',
        ]);

        $role = Role::where('slug', $request->role_slug)->firstOrFail();
        $role->syncPermissions($request->permissions);

        return response()->json([
            'message'     => '权限分配成功',
            'role'        => $role->only(['id', 'name', 'slug']),
            'permissions' => $role->permissions()->pluck('slug'),
        ]);
    }
}
