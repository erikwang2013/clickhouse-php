<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


namespace Erikwang2013\ClickHouse;

use Erikwang2013\ClickHouse\Webman\Install as WebmanInstall;

/**
 * Webman 插件安装/卸载入口。Webman 的 Plugin::install() 会在 PSR-4 根目录
 * （src/）查找 Install.php，发现 WEBMAN_PLUGIN 后调用这里的 install/uninstall。
 */
class Install
{
    public const WEBMAN_PLUGIN = true;

    private const PLUGIN_CONFIG_DIR = 'config/plugin/erikwang2013/clickhouse-php';

    public static function install(): void
    {
        if (!\function_exists('base_path') || !\function_exists('copy_dir')) {
            throw new \RuntimeException('Install requires a webman environment.');
        }

        $dir = base_path() . '/' . self::PLUGIN_CONFIG_DIR;
        if (!\is_dir($dir)) {
            \mkdir($dir, 0755, true);
        }

        // 默认 overwrite=false：重装/升级时保留用户已修改的配置
        copy_dir(WebmanInstall::configPath(), $dir . '/app.php');
    }

    public static function uninstall(): void
    {
        if (!\function_exists('base_path') || !\function_exists('remove_dir')) {
            throw new \RuntimeException('Uninstall requires a webman environment.');
        }

        $dir = base_path() . '/' . self::PLUGIN_CONFIG_DIR;
        if (\is_dir($dir) || \is_file($dir)) {
            remove_dir($dir);
        }
    }
}
