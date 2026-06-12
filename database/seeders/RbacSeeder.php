<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class RbacSeeder extends Seeder
{
    /**
     * 运行 RBAC 初始化
     */
    public function run(): void
    {
        Artisan::call('rbac:init', [
            '--email'    => 'admin@example.com',
            '--password' => 'password',
            '--name'     => '超级管理员',
        ]);

        $this->command->info('RBAC 数据填充完成！');
    }
}
