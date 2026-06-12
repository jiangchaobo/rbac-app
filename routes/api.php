<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RbacDemoController;

/*
|--------------------------------------------------------------------------
| API Routes — RBAC 演示
|--------------------------------------------------------------------------
*/

// 公开路由 — 无需认证
Route::get('/public', [RbacDemoController::class, 'publicPage']);

// 需要登录的路由组
Route::middleware('auth:sanctum')->group(function () {

    // 仪表盘 — 仅需登录
    Route::get('/dashboard', [RbacDemoController::class, 'dashboard']);

    // 代码中手动检查权限
    Route::get('/conditional', [RbacDemoController::class, 'conditionalAction']);

    // ===== 角色中间件示例 =====
    // 需要 admin 或 super-admin 角色
    Route::middleware('role:admin,super-admin')->group(function () {
        Route::get('/admin', [RbacDemoController::class, 'adminPanel']);
    });

    // ===== 权限中间件示例 =====
    // 需要 create-post 权限
    Route::middleware('permission:create-post')->group(function () {
        Route::post('/posts', [RbacDemoController::class, 'createPost']);
    });

    // 需要 delete-user 权限
    Route::middleware('permission:delete-user')->group(function () {
        Route::delete('/users/{id}', [RbacDemoController::class, 'deleteUser']);
    });

    // ===== RBAC 管理 API =====
    Route::middleware('role:super-admin')->group(function () {
        Route::get('/rbac/roles',       [RbacDemoController::class, 'listRoles']);
        Route::get('/rbac/permissions', [RbacDemoController::class, 'listPermissions']);
        Route::post('/rbac/assign-role',       [RbacDemoController::class, 'assignRoleToUser']);
        Route::post('/rbac/assign-permission', [RbacDemoController::class, 'assignPermissionToRole']);
    });
});
