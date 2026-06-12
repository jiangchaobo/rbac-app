# Laravel RBAC 权限管理系统

基于 Laravel 的完整 RBAC（Role-Based Access Control）实现。

## 数据库表结构

```
┌─────────┐     ┌──────────────┐     ┌─────────┐
│  users  │────▶│  role_user   │◀────│  roles  │
└─────────┘     └──────────────┘     └────┬────┘
                                          │
              ┌──────────────┐            │
              │permission_user│◀──┐        │
              └──────────────┘   │        │
                                 │        ▼
              ┌──────────────────┴──────────────┐
              │        permissions              │
              └──────────────────┬──────────────┘
                                 │
              ┌──────────────────┴──────────────┐
              │      permission_role            │
              └─────────────────────────────────┘
```

- **users**: 用户表
- **roles**: 角色表（如 super-admin, admin, editor, user）
- **permissions**: 权限表（如 create-post, delete-user）
- **role_user**: 用户-角色关联表
- **permission_role**: 角色-权限关联表
- **permission_user**: 用户-权限直接关联表（可选）

## 快速开始

### 1. 运行迁移

```bash
php artisan migrate
```

### 2. 初始化 RBAC

```bash
php artisan rbac:init
```

这将创建：
- 15 个基础权限（用户管理、角色管理、文章管理、系统设置）
- 4 个预设角色：超级管理员、管理员、编辑、普通用户
- 1 个超级管理员账号：admin@example.com / password

### 3. 注册 ServiceProvider

在 `config/app.php` 的 `providers` 中添加：
```php
App\Providers\RbacServiceProvider::class,
```

## 使用方式

### 路由中间件

```php
// 角色检查 — 需要 admin 或 super-admin 角色
Route::middleware('role:admin,super-admin')->group(function () {
    Route::get('/admin', [AdminController::class, 'index']);
});

// 权限检查 — 需要 create-post 权限
Route::middleware('permission:create-post')->group(function () {
    Route::post('/posts', [PostController::class, 'store']);
});

// 组合使用
Route::middleware(['auth', 'role:editor', 'permission:publish-post'])->group(function () {
    Route::post('/posts/{id}/publish', [PostController::class, 'publish']);
});
```

### 代码中检查

```php
// 检查角色
$user->hasRole('admin');              // 是否有 admin 角色
$user->hasAnyRole(['admin', 'editor']); // 是否有任一角色
$user->hasAllRoles(['admin', 'editor']); // 是否有所有角色
$user->isSuperAdmin();                // 是否为超级管理员

// 检查权限
$user->hasPermissionTo('create-post');      // 是否有某个权限
$user->hasAnyPermission(['create-post', 'edit-post']); // 是否有任一权限
$user->hasAllPermissions(['create-post', 'edit-post']); // 是否有所有权限

// 获取所有权限标识
$slugs = $user->getAllPermissionSlugs();  // ['view-posts', 'create-post', ...]

// 获取所有角色标识
$roles = $user->getRoleSlugs();           // ['editor']
```

### 分配角色和权限

```php
// 给用户分配角色
$user->assignRole('editor');
$user->assignRole(['editor', 'user']);
$user->syncRoles(['admin']);        // 覆盖原有角色
$user->removeRole('editor');

// 给用户直接分配权限
$user->givePermissionTo('create-post');
$user->givePermissionTo(['create-post', 'edit-post']);
$user->revokePermissionTo('create-post');

// 给角色分配权限
$role = Role::where('slug', 'editor')->first();
$role->givePermissionTo('publish-post');
$role->syncPermissions(['create-post', 'edit-post', 'publish-post']);
$role->revokePermissionTo('publish-post');
```

### Blade 模板指令

```blade
@role('admin')
    <a href="/admin">管理面板</a>
@endrole

@permission('create-post')
    <button>新建文章</button>
@endpermission

@superadmin
    <a href="/rbac/settings">系统配置</a>
@endsuperadmin
```

### Artisan 命令

```bash
# 创建权限
php artisan rbac:create-permission "导出数据" export-data --group=reports

# 创建角色并分配权限
php artisan rbac:create-role "数据分析师" analyst --permissions="view-posts,export-data"

# 给用户分配角色
php artisan rbac:assign-role 1 admin,editor
php artisan rbac:assign-role user@example.com editor

# 覆盖用户角色
php artisan rbac:assign-role 1 editor --sync
```

### 管理 API

| 方法 | 路径 | 说明 | 权限 |
|------|------|------|------|
| GET | `/api/rbac/roles` | 角色列表 | super-admin |
| GET | `/api/rbac/permissions` | 权限列表 | super-admin |
| POST | `/api/rbac/assign-role` | 分配角色给用户 | super-admin |
| POST | `/api/rbac/assign-permission` | 分配权限给角色 | super-admin |

## 预设角色与权限

| 角色 | 标识 | 权限 |
|------|------|------|
| 超级管理员 | super-admin | 全部权限（自动绕过所有检查） |
| 管理员 | admin | 用户管理 + 文章管理 |
| 编辑 | editor | 文章增删改查 + 发布 |
| 普通用户 | user | 查看文章 |

## 目录结构

```
app/
├── Console/Commands/
│   ├── RbacInit.php          # 初始化命令
│   ├── CreateRole.php        # 创建角色
│   ├── CreatePermission.php  # 创建权限
│   └── AssignRole.php        # 分配角色
├── Http/
│   ├── Controllers/
│   │   └── RbacDemoController.php  # 演示控制器
│   ├── Middleware/
│   │   ├── CheckRole.php       # 角色中间件
│   │   └── CheckPermission.php # 权限中间件
│   └── Kernel.php              # 中间件注册
├── Models/
│   ├── User.php       # 用户模型（使用 HasRoles trait）
│   ├── Role.php       # 角色模型
│   └── Permission.php # 权限模型
├── Traits/
│   └── HasRoles.php   # RBAC 核心 trait
└── Providers/
    └── RbacServiceProvider.php  # Blade 指令注册
```
