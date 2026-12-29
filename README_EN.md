# clickhouse-php

A PHP ClickHouse client. It talks to the ClickHouse HTTP interface (port 8123) by default and ships with a query builder, schema builder, migration system, and ORM, plus adapters for Laravel, ThinkPHP, Webman, Hyperf, Yii2, and Yii3.

Clean layering: `Manager → ClientInterface → PoolInterface → TransportInterface`. Client flavour, connection pool, and transport protocol each sit behind an interface and can be swapped.

[简体中文](README.md) | **English** | [한국어](docs/i18n/ko/README.md) | [Русский](docs/i18n/ru/README.md) | [Deutsch](docs/i18n/de/README.md) | [Français](docs/i18n/fr/README.md) | [Español](docs/i18n/es/README.md) | [Português](docs/i18n/pt/README.md) | [हिन्दी](docs/i18n/hi/README.md) | [العربية](docs/i18n/ar/README.md) | [বাংলা](docs/i18n/bn/README.md) | [Bahasa Indonesia](docs/i18n/id/README.md) | [日本語](docs/i18n/ja/README.md)

![clickhouse-php project pet: a cartoon hamster wearing a purple scarf](docs/pet.svg)

## Project Structure

```
clickhouse-php/
├── src/
│   ├── ClickHouse.php                  # static facade entry point
│   ├── Install.php                     # Webman plugin install / uninstall entry
│   ├── Client/                         # client layer: multi-connection, direct or pooled
│   │   ├── ClientInterface.php         # query / select / insert / ping
│   │   ├── Manager.php                 # multi-connection, lazy + cached instances
│   │   ├── HttpClient.php              # direct client: SQL assembly and response parsing
│   │   └── PooledClient.php            # pooled client: acquires and returns connections
│   ├── Query/                          # query builder
│   │   ├── Builder.php                 # fluent API and aggregate entry points
│   │   ├── Grammar.php                 # SELECT / DELETE compilation
│   │   ├── Expression.php              # raw expressions
│   │   └── Result.php                  # read-only result set
│   ├── Schema/                         # schema builder
│   │   ├── Builder.php                 # create / alter / drop / introspection
│   │   ├── Blueprint.php               # column and engine-parameter collection
│   │   ├── Column.php                  # column definition
│   │   └── Grammar.php                 # DDL compilation
│   ├── Migration/                      # migration system
│   │   ├── Migration.php               # base migration class
│   │   ├── Migrator.php                # run / rollback / refresh
│   │   └── Repository.php              # migration table IO and mutation waiting
│   ├── ORM/                            # ORM
│   │   ├── Model.php                   # ActiveRecord base class
│   │   └── Collection.php              # read-only model collection
│   ├── Pool/                           # connection pool
│   │   ├── PoolInterface.php           # get / put / stats / close
│   │   ├── AbstractPool.php            # shared pooling logic (counts, timeout, warmup)
│   │   ├── SwoolePool.php              # Swoole coroutine channel
│   │   ├── SwowPool.php                # Swow coroutine channel
│   │   ├── WorkermanPool.php           # Workerman coroutine channel
│   │   └── NoPool.php                  # classic FPM mode
│   ├── Transport/                      # transport layer
│   │   ├── TransportInterface.php      # send / close
│   │   └── HttpTransport.php           # Guzzle HTTP, parameter binding, FORMAT JSON
│   ├── Support/                        # Config / Quoter / Arr / Pet
│   ├── Exceptions/                     # exception hierarchy (1 base + 4 subclasses)
│   ├── Laravel/                        # ServiceProvider · Facade · Artisan commands
│   ├── ThinkPHP/                       # Service · Facade · command
│   ├── Webman/                         # Service · config template
│   ├── Hyperf/                         # ConfigProvider · coroutine pool · command
│   ├── Yii2/                           # application component · Bootstrap auto-registration
│   └── Yii3/                           # convenience entry point (registered via config/)
├── config/                             # Yii3 config-plugin: params.php / di.php
├── tests/                              # PHPUnit tests, mirrors src layout
├── docs/                               # design diagrams and docs
└── composer.json
```

## Architecture

![clickhouse-php architecture: entry, builder, client, pool, transport, support layers](docs/i18n/en/architecture.svg)

Six layers, each depending only on the abstract interface of the layer below:

| Layer | Responsibility | Key types |
|-------|----------------|-----------|
| Entry | Facade and framework adapters | `ClickHouse`, six framework adapters |
| Builder | Assembles queries and DDL without IO | `Query\Builder`, `Schema\Builder`, `ORM\Model`, `Migration\Migrator` |
| Client | Multi-connection management and execution entry | `Manager`, `HttpClient`, `PooledClient` |
| Pool | Connection reuse and concurrency ceiling | `PoolInterface`, `AbstractPool`, `NoPool` |
| Transport | Protocol encoding and error mapping | `HttpTransport` |
| Support | Config, quoting, exceptions, logging | `Support\*`, `Exceptions\*`, PSR-3 `LoggerInterface` |

## Features

![clickhouse-php features: query builder, schema builder, migrations, ORM, pooling, framework integration](docs/i18n/en/features.svg)

## Lifecycle

![clickhouse-php lifecycle: the nine-step query path, error branches, and migration lifecycle](docs/i18n/en/lifecycle.svg)

## Installation

```bash
composer require erikwang2013/clickhouse-php
```

- PHP >= 8.0 (verified on 8.0–8.6; CI covers PHP 8.6)
- Extension: `mbstring`
- Dependencies: `guzzlehttp/guzzle ^7.0 || ^8.0`, `psr/log ^3.0`

Run the tests with `composer test` (or `vendor/bin/phpunit --no-coverage`): 469 tests, 1025 assertions, all passing on PHP 8.5 and 8.6.

## Quick Start

### Standalone Usage (plain PHP)

No framework required. Initialise from `CLICKHOUSE_*` environment variables in one line:

```php
use Erikwang2013\ClickHouse\ClickHouse;

ClickHouse::bootstrap();   // same as ClickHouse::setManager(Manager::fromEnv())

$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}
```

For what environment variables cannot express (multiple connections, pool tuning), pass a config array explicitly:

```php
use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;

$config = [
    'default' => 'clickhouse',
    'connections' => [
        'clickhouse' => [
            'driver'   => 'http', // http
            'host'     => 'localhost',
            'port'     => 8123, // HTTP
            'database' => 'default',
            'username' => 'default',
            'password' => '',
            'timeout'  => 30,
            'https'    => false,         // true to use HTTPS
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
];

$manager = new Manager($config);
ClickHouse::setManager($manager);

// Query with builder
$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}

// Raw SQL
$result = ClickHouse::query('SELECT count(*) AS cnt FROM logs WHERE date = ?', ['2024-01-01']);
echo $result->first()['cnt'];

// Aggregation
$count = ClickHouse::table('logs')->where('level', 'error')->count();
$avgDuration = ClickHouse::table('logs')->avg('duration');
```

### Insert Data

```php
// Single row
ClickHouse::table('logs')->insert([
    'date'     => '2024-01-01',
    'level'    => 'info',
    'message'  => 'hello',
    'duration' => 12.5,
]);

// Batch insert
ClickHouse::table('logs')->insert([
    ['date' => '2024-01-01', 'level' => 'info',  'message' => 'a', 'duration' => 1.2],
    ['date' => '2024-01-02', 'level' => 'error', 'message' => 'b', 'duration' => 3.4],
]);
```

### Schema Builder

```php
ClickHouse::schema()->create('logs', function ($table) {
    $table->date('date');
    $table->dateTime('timestamp');
    $table->string('level');
    $table->string('message');
    $table->float64('duration');
    $table->engine('MergeTree')
          ->partitionBy('toYYYYMM(date)')
          ->orderBy(['date', 'timestamp', 'level']);
});

// Drop
ClickHouse::schema()->drop('logs');

// Alter
ClickHouse::schema()->alter('logs', function ($table) {
    $table->nullable('source', 'String');
});
```

### Migrations

Create a migration file (e.g. `2026_05_27_000000_create_logs_table.php`):

```php
use Erikwang2013\ClickHouse\Migration\Migration;

class CreateLogsTable extends Migration
{
    public function up(): void
    {
        $this->schema->create('logs', function ($table) {
            $table->date('date');
            $table->string('level');
            $table->engine('MergeTree')
                  ->partitionBy('toYYYYMM(date)')
                  ->orderBy(['date', 'level']);
        });
    }

    public function down(): void
    {
        $this->schema->drop('logs');
    }
}
```

Run:

```php
use Erikwang2013\ClickHouse\Migration\Migrator;
use Erikwang2013\ClickHouse\Migration\Repository;

$client = ClickHouse::getManager()->connection();
$repository = new Repository($client);
$migrator = new Migrator($client, $repository, '/path/to/migrations');

$migrator->install();   // Create migrations table
$migrator->run();       // Run pending
$migrator->rollback();  // Rollback last batch
$migrator->refresh();   // Rollback + re-run
```

### ORM

```php
use Erikwang2013\ClickHouse\ORM\Model;

class Log extends Model
{
    protected string $table = 'logs';
    protected string $connection = 'default';
}

// Queries
$logs = Log::where('level', 'error')
    ->orderBy('timestamp', 'desc')
    ->limit(50)
    ->get();

$log = Log::find(123);
$total = Log::where('date', '>=', '2024-01-01')->count();

// Batch insert
Log::insert([
    ['date' => '2024-01-01', 'level' => 'info'],
    ['date' => '2024-01-02', 'level' => 'error'],
]);
```

### Multiple Connections

```php
$config = [
    'default' => 'default',
    'connections' => [
        'default'   => ['driver' => 'http', 'host' => 'ch1.example.com', 'port' => 8123],
        'analytics' => ['driver' => 'http', 'host' => 'ch2.example.com', 'port' => 8123],
    ],
];

$manager = new Manager($config);
ClickHouse::setManager($manager);

ClickHouse::connection('analytics')->table('events')->get();
ClickHouse::table('events', 'analytics')->get();
```

## Framework Integration

### Laravel

Auto-discovered via Composer. Publish config:

```bash
php artisan vendor:publish --tag=clickhouse-config
```

```php
use Erikwang2013\ClickHouse\Laravel\Facades\ClickHouse;

ClickHouse::table('logs')->where('level', 'error')->get();
```

Artisan commands:

```bash
php artisan clickhouse:table-list
php artisan clickhouse:migration:install
php artisan clickhouse:migration:run
```

### ThinkPHP

Register in `app/service.php`:

```php
return [
    \Erikwang2013\ClickHouse\ThinkPHP\ClickHouseService::class,
];
```

```php
use Erikwang2013\ClickHouse\ThinkPHP\Facade as ClickHouse;

ClickHouse::table('logs')->get();
```

```bash
php think clickhouse:table-list
```

After registration the container binds `clickhouse` to the `Manager` instance. When the app has no `config/clickhouse.php`, the package default config is used (reading `CLICKHOUSE_*` environment variables); copy it to the app's `config/clickhouse.php` to override. Verified on ThinkPHP 8.1 with service discovery and the `clickhouse:table-list` command.

### Webman

When installed as a Webman plugin (the install hook triggered by `composer require erikwang2013/clickhouse-php`), the config is published to `config/plugin/erikwang2013/clickhouse-php/app.php` and loaded automatically. You can also copy `vendor/erikwang2013/clickhouse-php/src/Webman/config/clickhouse.php` there manually, or rely on the `CLICKHOUSE_*` environment variables.

```php
use Erikwang2013\ClickHouse\Webman\ClickHouseService;

ClickHouseService::table('logs')->where('level', 'error')->get();
```

### Hyperf

Auto-discovered via `ConfigProvider`. Supports coroutine connection pooling with Swoole.

```bash
php bin/hyperf.php vendor:publish erikwang2013/clickhouse-php
```

```php
use Erikwang2013\ClickHouse\Hyperf\ClickHouseConnection;

class LogController
{
    public function __construct(
        private ClickHouseConnection $clickhouse
    ) {}

    public function index()
    {
        return $this->clickhouse->table('logs')->get();
    }
}
```

### Yii2

One bootstrap line gives you a zero-config setup (reads `CLICKHOUSE_*` environment variables), for both web and console:

```php
// config/web.php, config/console.php
'bootstrap' => ['Erikwang2013\ClickHouse\Yii2\Bootstrap'],
```

You can also register it as a regular application component with your own connection parameters:

```php
// config/web.php
'components' => [
    'clickhouse' => [
        'class' => \Erikwang2013\ClickHouse\Yii2\ClickHouse::class,
        'config' => require __DIR__ . '/clickhouse.php',   // Manager config array, see "Configuration Reference"
    ],
],
```

```php
Yii::$app->clickhouse->table('logs')->where('level', 'error')->get();
ClickHouse::table('logs')->get();   // static facade: available once the component is initialised
```

Both entry points share one Manager; leave `config` empty to read `CLICKHOUSE_*` environment variables.

### Yii3

The package ships `config/params.php` and `config/di.php`; with `yiisoft/config` installed they are merged automatically — nothing to register.

```php
// override connection params in your app's config/params.php
return [
    'erikwang2013/clickhouse-php' => [
        'default' => 'default',
        'connections' => [
            'default' => [
                'driver' => 'http',
                'host' => 'ch.internal',
                'port' => 8123,
                'database' => 'logs',
            ],
        ],
    ],
];
```

```php
use Erikwang2013\ClickHouse\Yii3\ClickHouseConnection;

class LogController
{
    public function __construct(private ClickHouseConnection $clickhouse) {}

    public function index()
    {
        return $this->clickhouse->table('logs')->where('level', 'error')->get();
    }
}
```

Inject `Erikwang2013\ClickHouse\Client\Manager` (also registered) for multiple connections, pooling, or the raw client.

## Query Builder Reference

| Method | Description |
|--------|-------------|
| `table($name)` / `from($name)` | Set table name |
| `select([...])` / `selectRaw($expr)` | SELECT columns. `select()` back-quotes identifiers (so `` `order` `` works) and quotes both sides of `id as uid` aliases; use `selectRaw()` or an `Expression` for functions and subqueries |
| `where($col, $op, $val)` | WHERE clause (2-arg defaults to `=`). A `null` value becomes `IS NULL` / `IS NOT NULL` |
| `orWhere($col, $op, $val)` | OR WHERE clause |
| `whereIn($col, $arr)` / `whereNotIn($col, $arr)` | WHERE IN / NOT IN |
| `whereBetween($col, [$min, $max])` | WHERE BETWEEN |
| `whereNull($col)` / `whereNotNull($col)` | IS NULL / IS NOT NULL |
| `whereRaw($sql)` | Raw WHERE expression (never pass user input) |
| `prewhere($col, $op, $val)` | PREWHERE, emitted before WHERE |
| `orderBy($col, $dir)` | ORDER BY (default ASC) |
| `groupBy(...$cols)` | GROUP BY |
| `having($col, $op, $val)` / `havingRaw($sql)` | HAVING, emitted after GROUP BY. `having()` treats its first argument as an identifier to quote, so aggregate conditions (`count() > 100`) need `havingRaw()` or `new Expression('count()')` |
| `limit($n)` / `offset($n)` | Pagination |
| `final()` | FINAL (deduplicating reads) |
| `sample($ratio)` | SAMPLE, e.g. `sample(0.1)` |
| `settings([...])` | Query-level SETTINGS, e.g. `settings(['max_execution_time' => 30])` |
| `count()` / `sum($col)` / `avg($col)` / `min($col)` / `max($col)` | Aggregates |
| `insert($data)` | Insert (single or batch). Every row in a batch must have the same columns — a missing or unknown column is an error instead of a silently shifted value |
| `delete()` | Delete (ALTER TABLE ... DELETE). **Requires a WHERE clause**, otherwise it throws |
| `get()` | Execute query, returns Result |
| `first()` | Return first row |
| `toSql()` | Get generated SQL |

### Large Result Sets and Streaming

`get()` decodes the whole result into a PHP array, costing roughly 7× the response size (measured on a narrow 5-column table: 93 B/row on the wire → 677 B/row decoded; 100k rows ≈ 73 MB). For large data use `stream()`, whose memory use is independent of the result size:

```php
use Erikwang2013\ClickHouse\Client\StreamingClientInterface;

$client = ClickHouse::client();           // the underlying client; connection() returns a builder
if ($client instanceof StreamingClientInterface) {
    foreach ($client->stream('SELECT * FROM logs') as $row) {   // FORMAT JSONEachRow
        echo $row['message'], PHP_EOL;
    }
}

// For statements with their own FORMAT (CSV/TSV/...), raw() returns the body untouched
$csv = $client->raw('SELECT * FROM logs FORMAT CSV');
```

With a pool, `stream()` returns the connection once the generator is exhausted (or destroyed after an early `break`).

### Raw SQL Entry Points

These are verbatim SQL channels — passing user input to them hands over the database: `selectRaw()`, `whereRaw()`, `havingRaw()`, `new Expression($sql)`, the values passed to `Blueprint::settings()`, and column type strings such as `array($name, $type)`. Identifiers and values are escaped (back-quoted column names, type-aware value quoting), but raw SQL fragments are not touched at all.

An `Expression` can be passed to `select()` (inside the array), `where()`, `prewhere()`, `having()`, `orderBy()` and `groupBy()` for things like `rand()` or `toStartOfHour(ts)`.

## Schema Column Types

| Method | ClickHouse Type |
|--------|----------------|
| `string($name)` | String |
| `fixedString($name, $len)` | FixedString(N) |
| `int8/16/32/64($name)` | Int8/16/32/64 |
| `uint8/16/32/64($name)` | UInt8/16/32/64 |
| `float32($name)` / `float64($name)` | Float32 / Float64 |
| `decimal($name, $p, $s)` | Decimal(P, S) |
| `date($name)` | Date |
| `dateTime($name)` | DateTime |
| `dateTime64($name, $p)` | DateTime64(P) |
| `uuid($name)` | UUID |
| `bool($name)` | Bool |
| `array($name, $type)` | Array(T) |
| `nullable($name, $type)` | Nullable(T) |
| `lowCardinality($name, $type)` | LowCardinality(T) |

## Configuration Reference

```php
[
    'default' => 'clickhouse',
    'connections' => [
        'clickhouse' => [
            'driver'   => 'http', // http
            'host'     => 'localhost',
            'port'     => 8123, // HTTP
            'database' => 'default',
            'username' => 'default',
            'password' => '',
            'timeout'  => 30,
            'https'    => false,
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
    'query_log' => false,
];
```

About the pool: the `pool` config only takes effect when a usable coroutine channel exists (Swoole / Swow / Workerman). Under FPM and other synchronous runtimes it is ignored and connections go direct — no concurrency ceiling is imposed on you. Also note the HTTP driver uses synchronous Guzzle, so pooling buys you "cap the number of concurrent connections + reuse client objects", **not** non-blocking IO — for that you must enable Swoole's curl hook yourself (`Swoole\Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL)`, it is not part of `SWOOLE_HOOK_ALL`) or plug in hyperf/guzzle's CoroutineHandler. `pool.driver` accepts `swoole|swow|workerman|none`.

## Error Handling

All exceptions extend `ClickHouseException`:

```php
use Erikwang2013\ClickHouse\Exceptions\{
    ClickHouseException,
    ConnectionException,
    QueryException,
    TimeoutException,
    PoolException,
};

try {
    ClickHouse::table('logs')->get();
} catch (ConnectionException | TimeoutException $e) {
    // Connection or timeout issues
} catch (QueryException $e) {
    echo $e->getMessage();
    echo $e->getSql();      // Original SQL
} catch (ClickHouseException $e) {
    // Other exceptions
}
```

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `CLICKHOUSE_CONNECTION` | default | Default connection name |
| `CLICKHOUSE_HOST` | localhost | Server host |
| `CLICKHOUSE_PORT` | 8123 | HTTP port |
| `CLICKHOUSE_DB` | default | Database name |
| `CLICKHOUSE_USER` | default | Username |
| `CLICKHOUSE_PASS` | — | Password |
| `CLICKHOUSE_TIMEOUT` | 30 | Timeout (seconds) |
| `CLICKHOUSE_HTTPS` | false | Use HTTPS (password is plaintext when false) |
| `CLICKHOUSE_DRIVER` | http | Driver type |
| `CLICKHOUSE_POOL_MIN` | 2 | Min connections |
| `CLICKHOUSE_POOL_MAX` | 16 | Max connections |
| `CLICKHOUSE_POOL_TIMEOUT` | 5.0 | Pool acquire timeout (seconds) |

In plain PHP these are read by `ClickHouse::bootstrap()` / `Manager::fromEnv()`, and the six framework config files read the same set of variable names (including `CLICKHOUSE_HTTPS`).

## Support

| WeChat | Alipay |
|--------|--------|
| ![WeChat Pay](docs/weixinpay.png) | ![Alipay](docs/alipay.png) |

Thank you for your support!

## Project pet

The package ships a hamster mascot with 12 expression forms. The console commands use them, and they are also available from code:

```php
use Erikwang2013\ClickHouse\Support\Pet;

Pet::forms();          // all 12 form names
Pet::svg('smile');     // SVG markup
Pet::path('smile');    // absolute SVG path
Pet::lines('smile');   // full terminal banner
Pet::face('smile');    // compact terminal face
```

## License

MIT License. Copyright (c) 2026 erik [erik@erik.xyz](mailto:erik@erik.xyz) — https://erik.xyz
