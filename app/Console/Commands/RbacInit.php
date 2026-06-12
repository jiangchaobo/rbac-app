<?php

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

class RbacInit extends Command
{
    protected $signature = 'rbac:init
                            {--email=admin@example.com : 超级管理员邮箱}
                            {--password=password : 超级管理员密码}
                            {--name=管理员 : 超级管理员名称}';

    protected $description = '初始化 RBAC 系统：创建基础权限、角色和超级管理员';

    public function handle(): int
    {
        $this->info('========== 初始化 RBAC 系统 ==========');

        // ========== 1. 创建基础权限 ==========
        $this->info(PHP_EOL . '[1/4] 创建基础权限...');

        $permissionGroups = [
            'users' => [
                ['name' => '查看用户列表', 'slug' => 'view-users'],
                ['name' => '创建用户',     'slug' => 'create-user'],
                ['name' => '编辑用户',     'slug' => 'edit-user'],
                ['name' => '删除用户',     'slug' => 'delete-user'],
            ],
            'roles' => [
                ['name' => '查看角色列表', 'slug' => 'view-roles'],
                ['name' => '创建角色',     'slug' => 'create-role'],
                ['name' => '编辑角色',     'slug' => 'edit-role'],
                ['name' => '删除角色',     'slug' => 'delete-role'],
            ],
            'posts' => [
                ['name' => '查看文章列表', 'slug' => 'view-posts'],
                ['name' => '创建文章',     'slug' => 'create-post'],
                ['name' => '编辑文章',     'slug' => 'edit-post'],
                ['name' => '删除文章',     'slug' => 'delete-post'],
                ['name' => '发布文章',     'slug' => 'publish-post'],
            ],
            'settings' => [
                ['name' => '查看系统设置', 'slug' => 'view-settings'],
                ['name' => '修改系统设置', 'slug' => 'edit-settings'],
            ],
        ];

        $allPermissions = [];

        foreach ($permissionGroups as $group => $permissions) {
            foreach ($permissions as $perm) {
                Permission::firstOrCreate(
                    ['slug' => $perm['slug']],
                    [
                        'name'        => $perm['name'],
                        'slug'        => $perm['slug'],
                        'description' => $perm['name'],
                        'group'       => $group,
                    ]
                );
                $allPermissions[] = $perm['slug'];
                $this->line("  ✓ 权限: {$perm['name']} ({$perm['slug']})");
            }
        }

        // ========== 2. 创建角色 ==========
        $this->info(PHP_EOL . '[2/4] 创建角色...');

        // 超级管理员 — 拥有所有权限
        $superAdmin = Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => '超级管理员', 'description' => '系统最高权限角色']
        );
        $superAdmin->syncPermissions($allPermissions);
        $this->line('  ✓ 角色: 超级管理员 (super-admin) — 全部权限');

        // 管理员 — 用户管理 + 文章管理
        $admin = Role::firstOrCreate(
            ['slug' => 'admin'],
            ['name' => '管理员', 'description' => '日常管理员角色']
        );
        $admin->syncPermissions([
            'view-users', 'create-user', 'edit-user',
            'view-roles', 'view-posts', 'create-post',
            'edit-post', 'delete-post', 'publish-post',
        ]);
        $this->line('  ✓ 角色: 管理员 (admin) — 用户管理 + 文章管理');

        // 编辑 — 文章管理
        $editor = Role::firstOrCreate(
            ['slug' => 'editor'],
            ['name' => '编辑', 'description' => '内容编辑角色']
        );
        $editor->syncPermissions([
            'view-posts', 'create-post', 'edit-post', 'publish-post',
        ]);
        $this->line('  ✓ 角色: 编辑 (editor) — 内容管理');

        // 普通用户 — 仅查看
        $user = Role::firstOrCreate(
            ['slug' => 'user'],
            ['name' => '普通用户', 'description' => '普通注册用户']
        );
        $user->syncPermissions(['view-posts']);
        $this->line('  ✓ 角色: 普通用户 (user) — 查看文章');

        // ========== 3. 创建超级管理员用户 ==========
        $this->info(PHP_EOL . '[3/4] 创建超级管理员...');

        $email    = $this->option('email');
        $password = $this->option('password');
        $name     = $this->option('name');

        $adminUser = User::firstOrCreate(
            ['email' => $email],
            [
                'name'     => $name,
                'password' => bcrypt($password),
            ]
        );

        $adminUser->assignRole('super-admin');
        $this->line("  ✓ 超级管理员: {$name} <{$email}>");

        // ========== 4. 完成 ==========
        $this->info(PHP_EOL . '[4/4] RBAC 初始化完成！');
        $this->newLine();
        $this->table(
            ['角色', '标识', '描述'],
            [
                ['超级管理员', 'super-admin', '全部权限'],
                ['管理员',     'admin',       '用户管理 + 文章管理'],
                ['编辑',       'editor',      '内容管理'],
                ['普通用户',   'user',        '查看文章'],
            ]
        );

        $this->info("超级管理员账号: {$email} / {$password}");

        return self::SUCCESS;
    }
}
