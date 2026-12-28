<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


declare(strict_types=1);

namespace Erikwang2013\ClickHouse\Tests\Webman;

use Erikwang2013\ClickHouse\Install;
use Erikwang2013\ClickHouse\Webman\Install as WebmanInstall;
use PHPUnit\Framework\TestCase;

/**
 * Method order matters: the "webman functions missing" cases run first and
 * must pass BEFORE tests/Webman/stubs.php is loaded by the install tests.
 */
class InstallTest extends TestCase
{
    private const PLUGIN_DIR = 'config/plugin/erikwang2013/clickhouse-php';

    public function testInstallThrowsWithoutWebmanFunctions(): void
    {
        $this->assertFalse(function_exists('base_path'));
        $this->assertFalse(function_exists('copy_dir'));
        $this->expectException(\RuntimeException::class);
        Install::install();
    }

    public function testUninstallThrowsWithoutWebmanFunctions(): void
    {
        $this->assertFalse(function_exists('remove_dir'));
        $this->expectException(\RuntimeException::class);
        Install::uninstall();
    }

    public function testInstallCopiesConfigToPluginDirectory(): void
    {
        require_once __DIR__ . '/stubs.php';
        $base = $this->makeBasePath();

        try {
            Install::install();

            $dest = $base . '/' . self::PLUGIN_DIR . '/app.php';
            $this->assertFileExists($dest);
            $this->assertSame(file_get_contents(WebmanInstall::configPath()), file_get_contents($dest));
        } finally {
            \WebmanFixture::$basePath = null;
            if (function_exists('remove_dir') && is_dir($base)) {
                remove_dir($base);
            }
        }
    }

    public function testInstallKeepsExistingUserConfig(): void
    {
        $base = $this->makeBasePath();
        $dest = $base . '/' . self::PLUGIN_DIR . '/app.php';
        mkdir(dirname($dest), 0755, true);
        file_put_contents($dest, "<?php return ['custom' => true];\n");

        try {
            Install::install();
            $this->assertSame("<?php return ['custom' => true];\n", file_get_contents($dest));
        } finally {
            \WebmanFixture::$basePath = null;
            remove_dir($base);
        }
    }

    public function testUninstallRemovesPluginConfig(): void
    {
        $base = $this->makeBasePath();

        try {
            Install::install();
            $dir = $base . '/' . self::PLUGIN_DIR;
            $this->assertDirectoryExists($dir);

            Install::uninstall();
            $this->assertDirectoryDoesNotExist($dir);
        } finally {
            \WebmanFixture::$basePath = null;
            if (is_dir($base)) {
                remove_dir($base);
            }
        }
    }

    public function testUninstallDoesNothingWhenNotInstalled(): void
    {
        $base = $this->makeBasePath();

        try {
            Install::uninstall();
            $this->assertDirectoryDoesNotExist($base . '/' . self::PLUGIN_DIR);
        } finally {
            \WebmanFixture::$basePath = null;
            remove_dir($base);
        }
    }

    private function makeBasePath(): string
    {
        $base = sys_get_temp_dir() . '/clickhouse-webman-' . uniqid('', true);
        mkdir($base, 0755, true);
        \WebmanFixture::$basePath = $base;

        return $base;
    }
}
