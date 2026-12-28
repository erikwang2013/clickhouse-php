<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


declare(strict_types=1);

/**
 * Stub of webman helper functions (workerman/webman-framework) used by
 * src/Install.php. Loaded by tests/Webman/InstallTest.php AFTER the
 * "missing functions throw" cases have run.
 */

final class WebmanFixture
{
    public static ?string $basePath = null;
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $base = (string) WebmanFixture::$basePath;

        return $path === '' ? $base : $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('copy_dir')) {
    function copy_dir(string $source, string $dest, bool $overwrite = false): void
    {
        if (is_dir($source)) {
            if (!is_dir($dest)) {
                mkdir($dest, 0755, true);
            }
            foreach (scandir($source) ?: [] as $file) {
                if ($file !== '.' && $file !== '..') {
                    copy_dir($source . '/' . $file, $dest . '/' . $file, $overwrite);
                }
            }
        } elseif (is_file($source) && ($overwrite || !file_exists($dest))) {
            copy($source, $dest);
        }
    }
}

if (!function_exists('remove_dir')) {
    function remove_dir(string $dir): bool
    {
        if (is_link($dir) || is_file($dir)) {
            return unlink($dir);
        }
        if (!is_dir($dir)) {
            return false;
        }
        foreach (array_diff(scandir($dir) ?: [], ['.', '..']) as $file) {
            is_dir($dir . '/' . $file) && !is_link($dir . '/' . $file)
                ? remove_dir($dir . '/' . $file)
                : unlink($dir . '/' . $file);
        }

        return rmdir($dir);
    }
}
