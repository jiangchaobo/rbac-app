<?php

namespace App\Console\Commands;

use App\Models\Permission;
use Illuminate\Console\Command;

class CreatePermission extends Command
{
    protected $signature = 'rbac:create-permission
                            {name : 权限名称，如 "创建文章"}
                            {slug : 权限标识，如 create-post}
                            {--description= : 权限描述}
                            {--group= : 权限分组，如 posts}';

    protected $description = '创建一个新权限';

    public function handle(): int
    {
        $permission = Permission::create([
            'name'        => $this->argument('name'),
            'slug'        => $this->argument('slug'),
            'description' => $this->option('description'),
            'group'       => $this->option('group'),
        ]);

        $this->info("权限 [{$permission->name}] (slug: {$permission->slug}) 创建成功！");

        return self::SUCCESS;
    }
}
