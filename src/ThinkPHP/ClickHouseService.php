<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


namespace Erikwang2013\ClickHouse\ThinkPHP;

use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;
use think\Service;

class ClickHouseService extends Service
{
    public function register(): void
    {
        // 应用未提供 config/clickhouse.php 时回落包内默认配置（读取 CLICKHOUSE_* 环境变量）
        $config = $this->app->config->get('clickhouse') ?: require __DIR__ . '/config/clickhouse.php';
        $manager = new Manager($config);
        ClickHouse::setManager($manager);
        $this->app->instance('clickhouse', $manager);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                command\ClickHouse::class,
            ]);
        }
    }
}