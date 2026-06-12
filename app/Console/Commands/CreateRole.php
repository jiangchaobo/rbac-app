<?php

namespace App\Console\Commands;

use App\Models\Role;
use Illuminate\Console\Command;

class CreateRole extends Command
{
    protected $signature = 'rbac:create-role
                            {name : 角色名称，如 "管理员"}
                            {slug : 角色标识，如 admin}
                            {--description= : 角色描述}
                            {--permissions= : 分配权限标识，逗号分隔}';

    protected $description = '创建一个新角色并可选择分配权限';

    public function handle(): int
    {
        $role = Role::create([
            'name'        => $this->argument('name'),
            'slug'        => $this->argument('slug'),
            'description' => $this->option('description'),
        ]);

        $this->info("角色 [{$role->name}] (slug: {$role->slug}) 创建成功！");

        // 如果有指定权限，则分配
        if ($permissions = $this->option('permissions')) {
            $slugs = array_map('trim', explode(',', $permissions));
            $role->syncPermissions($slugs);
            $this->info("已为角色分配权限: " . implode(', ', $slugs));
        }

        return self::SUCCESS;
    }
}
