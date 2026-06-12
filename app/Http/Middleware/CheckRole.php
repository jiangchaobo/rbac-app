<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * 检查用户是否拥有指定角色
     *
     * 用法: Route::middleware('role:admin')->... 
     *       Route::middleware('role:admin,editor')->...  (任一角色即可)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!$request->user()) {
            abort(401, '未登录');
        }

        // 超级管理员直接放行
        if ($request->user()->isSuperAdmin()) {
            return $next($request);
        }

        if (!$request->user()->hasAnyRole($roles)) {
            abort(403, '您没有访问该资源的权限（需要角色: ' . implode(', ', $roles) . '）');
        }

        return $next($request);
    }
}
