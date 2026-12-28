<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


declare(strict_types=1);

namespace {
    if (!function_exists('config')) {
        function config(?string $key = null, mixed $default = null): mixed
        {
            return $GLOBALS['ch_webman_test_config'] ?? $default;
        }
    }
}

namespace Erikwang2013\ClickHouse\Tests\Webman {

    use Erikwang2013\ClickHouse\ClickHouse;
    use Erikwang2013\ClickHouse\Webman\ClickHouseService;
    use PHPUnit\Framework\TestCase;

    class AdapterTest extends TestCase
    {
        protected function setUp(): void
        {
            $GLOBALS['ch_webman_test_config'] = [
                'default' => 'clickhouse',
                'connections' => [
                    'clickhouse' => [
                        'driver' => 'http',
                        'host' => 'localhost',
                        'port' => 8123,
                        'database' => 'default',
                        'username' => 'default',
                        'password' => '',
                    ],
                ],
            ];
            $this->resetStatic();
        }

        protected function tearDown(): void
        {
            unset($GLOBALS['ch_webman_test_config']);
            $this->resetStatic();
        }

        private function resetStatic(): void
        {
            foreach ([[ClickHouse::class, 'manager'], [ClickHouseService::class, 'manager']] as [$class, $property]) {
                $ref = new \ReflectionProperty($class, $property);
                if (PHP_VERSION_ID < 80100) {
                    $ref->setAccessible(true);
                }
                $ref->setValue(null, null);
            }
        }

        public function testStaticCallInitializesFacadeFromConfig(): void
        {
            $this->assertSame('SELECT * FROM `logs`', ClickHouseService::table('logs')->toSql());
        }

        public function testInstanceReusesManagerAndWiresFacade(): void
        {
            $this->assertSame(ClickHouseService::instance(), ClickHouseService::instance());
            $this->assertSame(ClickHouseService::instance(), ClickHouse::getManager());
        }
    }
}
