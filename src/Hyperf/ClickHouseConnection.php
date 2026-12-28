<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


declare(strict_types=1);

namespace Erikwang2013\ClickHouse\Hyperf;

use Erikwang2013\ClickHouse\Client\ClientInterface;
use Erikwang2013\ClickHouse\Query\Builder;
use Erikwang2013\ClickHouse\Query\Result;
use Erikwang2013\ClickHouse\Hyperf\Pool\PoolFactory;

class ClickHouseConnection
{
    private ?ClientInterface $client = null;
    private ?string $connectionName = null;

    public function __construct(
        private PoolFactory $poolFactory,
    ) {
    }

    public function connection(?string $name = null): ClientInterface
    {
        if ($this->client !== null && $name !== null && $name !== $this->connectionName) {
            $this->release();
        }
        if ($this->client === null) {
            $this->connectionName = $name;
            $this->client = $this->poolFactory->getPool($name)->get();
        }
        return $this->client;
    }

    public function table(string $table): Builder
    {
        return (new Builder($this->connection()))->table($table);
    }

    public function query(string $sql, array $bindings = []): Result
    {
        return $this->connection()->query($sql, $bindings);
    }

    public function release(): void
    {
        if ($this->client !== null) {
            $pool = $this->poolFactory->getPool($this->connectionName);
            $pool->put($this->client);
            $this->client = null;
        }
    }

    public function __destruct()
    {
        $this->release();
    }
}