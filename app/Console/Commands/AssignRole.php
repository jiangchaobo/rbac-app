<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Role;
use Illuminate\Console\Command;

class AssignRole extends Command
{
    protected $signature = 'rbac:assign-role
                            {user : 用户 ID 或邮箱}
                            {roles : 角色标识，逗号分隔}
                            {--sync : 同步模式，覆盖原有角色}';

    protected $description = '为用户分配角色';

    public function handle(): int
    {
        $userInput = $this->argument('user');

        $user = is_numeric($userInput)
            ? User::find($userInput)
            : User::where('email', $userInput)->first();

        if (!$user) {
            $this->error("用户不存在: {$userInput}");
            return self::FAILURE;
        }

        $roleSlugs = array_map('trim', explode(',', $this->argument('roles')));

        if ($this->option('sync')) {
            $user->syncRoles($roleSlugs);
            $this->info("用户 [{$user->name}] 角色已同步为: " . implode(', ', $roleSlugs));
        } else {
            $user->assignRole($roleSlugs);
            $this->info("用户 [{$user->name}] 已分配角色: " . implode(', ', $roleSlugs));
        }

        return self::SUCCESS;
    }
}
