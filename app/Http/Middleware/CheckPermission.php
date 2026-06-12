<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * 检查用户是否拥有指定权限
     *
     * 用法: Route::middleware('permission:create-post')->... 
     *       Route::middleware('permission:create-post,edit-post')->...  (任一权限即可)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$permissions
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        if (!$request->user()) {
            abort(401, '未登录');
        }

        // 超级管理员直接放行
        if ($request->user()->isSuperAdmin()) {
            return $next($request);
        }

        if (!$request->user()->hasAnyPermission($permissions)) {
            abort(403, '您没有执行该操作的权限（需要权限: ' . implode(', ', $permissions) . '）');
        }

        return $next($request);
    }
}
