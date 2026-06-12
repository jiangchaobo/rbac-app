<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'RBAC App') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .card { background: white; border-radius: 16px; padding: 60px 48px; box-shadow: 0 20px 60px rgba(0,0,0,0.15); text-align: center; max-width: 520px; width: 90%; }
        .icon { font-size: 56px; margin-bottom: 20px; }
        h1 { font-size: 32px; color: #1f2937; margin-bottom: 12px; font-weight: 700; }
        p { color: #6b7280; margin-bottom: 28px; line-height: 1.7; font-size: 16px; }
        .features { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-bottom: 28px; }
        .tag { background: #f3f4f6; color: #374151; padding: 6px 16px; border-radius: 20px; font-size: 13px; font-weight: 500; }
        .info { background: #fef3c7; border: 1px solid #fcd34d; border-radius: 8px; padding: 14px 18px; text-align: left; font-size: 13px; color: #92400e; line-height: 1.6; }
        .info code { background: #fde68a; padding: 2px 6px; border-radius: 4px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">🛡️</div>
        <h1>RBAC App</h1>
        <p>基于 Laravel 的完整 RBAC 权限管理系统，支持角色、权限、中间件、Blade 指令和 Artisan 命令。</p>
        <div class="features">
            <span class="tag">角色管理</span>
            <span class="tag">权限控制</span>
            <span class="tag">Blade 指令</span>
            <span class="tag">API 接口</span>
        </div>
        <div class="info">
            快速开始：<br>
            <code>php artisan migrate</code> — 运行数据库迁移<br>
            <code>php artisan rbac:init</code> — 初始化角色和权限
        </div>
    </div>
</body>
</html>
