<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


declare(strict_types=1);

namespace Erikwang2013\ClickHouse\Tests\Hyperf;

use Erikwang2013\ClickHouse\Client\ClientInterface;
use Erikwang2013\ClickHouse\Client\HttpClient;
use Erikwang2013\ClickHouse\Hyperf\ClickHouseConnection;
use Erikwang2013\ClickHouse\Hyperf\Pool\ClickHousePool;
use Erikwang2013\ClickHouse\Hyperf\Pool\PoolFactory;
use Erikwang2013\ClickHouse\Pool\PoolInterface;
use Erikwang2013\ClickHouse\Tests\Pool\ChannelStub;
use Mockery;
use PHPUnit\Framework\TestCase;

class AdapterTest extends TestCase
{
    private function config(): array
    {
        return [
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
                'olap' => [
                    'driver' => 'http',
                    'host' => 'localhost',
                    'port' => 8123,
                    'database' => 'analytics',
                    'username' => 'default',
                    'password' => '',
                ],
            ],
            'pool' => [
                'min_connections' => 0,
                'max_connections' => 2,
                'connection_timeout' => 0.01,
            ],
        ];
    }

    /**
     * Swoole channels only work inside a coroutine; without the extension use the
     * in-memory stub so the test still exercises the real pool classes.
     */
    private function runInCoroutine(\Closure $fn): void
    {
        if (function_exists('Swoole\Coroutine\run')) {
            $error = null;
            \Swoole\Coroutine\run(function () use ($fn, &$error) {
                try {
                    $fn();
                } catch (\Throwable $e) {
                    $error = $e;
                }
            });
            if ($error !== null) {
                throw $error;
            }
            return;
        }

        ChannelStub::register(\Swoole\Coroutine\Channel::class);
        $fn();
    }

    public function testConnectionUsesConfiguredDefaultConnection(): void
    {
        $this->runInCoroutine(function () {
            $connection = new ClickHouseConnection(new PoolFactory($this->config()));

            $client = $connection->connection();

            $this->assertInstanceOf(HttpClient::class, $client);
            $connection->release();
        });
    }

    public function testConnectionSwitchesPoolWhenNameChanges(): void
    {
        $defaultPool = Mockery::mock(PoolInterface::class);
        $otherPool = Mockery::mock(PoolInterface::class);
        $first = Mockery::mock(ClientInterface::class);
        $second = Mockery::mock(ClientInterface::class);

        $factory = Mockery::mock(PoolFactory::class);
        $factory->shouldReceive('getPool')->twice()->with(null)->andReturn($defaultPool);
        $factory->shouldReceive('getPool')->twice()->with('olap')->andReturn($otherPool);
        $defaultPool->shouldReceive('get')->once()->andReturn($first);
        $defaultPool->shouldReceive('put')->once()->with($first);
        $otherPool->shouldReceive('get')->once()->andReturn($second);
        $otherPool->shouldReceive('put')->once()->with($second);

        $connection = new ClickHouseConnection($factory);

        $this->assertSame($first, $connection->connection());
        $this->assertSame($second, $connection->connection('olap'));
        $connection->release();
    }

    public function testPoolFactoryResolvesDefaultConnectionFromConfig(): void
    {
        if (!class_exists(\Swoole\Coroutine\Channel::class, false)) {
            ChannelStub::register(\Swoole\Coroutine\Channel::class);
        }

        $factory = new PoolFactory($this->config());

        $pool = $factory->getPool();

        $this->assertInstanceOf(ClickHousePool::class, $pool);
        $this->assertSame($pool, $factory->getPool('clickhouse'));
    }

    public function testPoolFactoryRejectsUnknownConnection(): void
    {
        $factory = new PoolFactory($this->config());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('missing');
        $factory->getPool('missing');
    }

    protected function tearDown(): void
    {
        Mockery::close();
    }
}
