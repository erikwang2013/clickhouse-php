# clickhouse-php

PHP-клиент для ClickHouse. По умолчанию работает через HTTP-интерфейс ClickHouse (порт 8123); включает конструктор запросов, Schema Builder, систему миграций и ORM, а также адаптеры для Laravel, ThinkPHP, Webman, Hyperf, Yii2 и Yii3.

Слои разделены: `Manager → ClientInterface → PoolInterface → TransportInterface` — форма клиента, пул соединений и транспортный протокол работают через интерфейсы и могут быть заменены.

[简体中文](../../../README.md) | [English](../../../README_EN.md) | [한국어](../ko/README.md) | **Русский** | [Deutsch](../de/README.md) | [Français](../fr/README.md) | [Español](../es/README.md) | [Português](../pt/README.md) | [हिन्दी](../hi/README.md) | [العربية](../ar/README.md) | [বাংলা](../bn/README.md) | [Bahasa Indonesia](../id/README.md) | [日本語](../ja/README.md)

![Талисман проекта clickhouse-php: мультяшный хомяк в фиолетовом шарфе](../../pet.svg)

## Структура проекта

```
clickhouse-php/
├── src/
│   ├── ClickHouse.php                  # Статическая точка входа (фасад)
│   ├── Install.php                     # точка входа установки/удаления плагина Webman
│   ├── Client/                         # Слой клиента: несколько соединений, прямой доступ / пул
│   │   ├── ClientInterface.php         # query / select / insert / ping
│   │   ├── Manager.php                 # Управление соединениями, ленивая загрузка + кэш экземпляров
│   │   ├── HttpClient.php              # Прямой клиент: сборка SQL и разбор ответа
│   │   └── PooledClient.php            # Клиент с пулом: сам берёт и возвращает соединение
│   ├── Query/                          # Конструктор запросов
│   │   ├── Builder.php                 # Цепочный API и агрегаты
│   │   ├── Grammar.php                 # Компиляция синтаксиса SELECT / DELETE
│   │   ├── Expression.php              # Сырое выражение
│   │   └── Result.php                  # Результат только для чтения
│   ├── Schema/                         # Schema Builder
│   │   ├── Builder.php                 # create / alter / drop / запрос метаданных
│   │   ├── Blueprint.php               # Сбор столбцов и параметров движка
│   │   ├── Column.php                  # Определение столбца
│   │   └── Grammar.php                 # Компиляция синтаксиса DDL
│   ├── Migration/                      # Система миграций
│   │   ├── Migration.php               # Базовый класс миграции
│   │   ├── Migrator.php                # run / rollback / refresh
│   │   └── Repository.php              # Чтение и запись журнала миграций, ожидание mutation
│   ├── ORM/                            # ORM
│   │   ├── Model.php                   # Базовый класс ActiveRecord
│   │   └── Collection.php              # Коллекция моделей только для чтения
│   ├── Pool/                           # Пул соединений
│   │   ├── PoolInterface.php           # get / put / stats / close
│   │   ├── AbstractPool.php            # Общая логика пула (учёт, таймауты, пополнение)
│   │   ├── SwoolePool.php              # Канал корутин Swoole
│   │   ├── SwowPool.php                # Канал корутин Swow
│   │   ├── WorkermanPool.php           # Канал корутин Workerman
│   │   └── NoPool.php                  # Классический режим FPM
│   ├── Transport/                      # Транспортный слой
│   │   ├── TransportInterface.php      # send / close
│   │   └── HttpTransport.php           # Guzzle HTTP, привязка параметров и FORMAT JSON
│   ├── Support/                        # Config / Quoter / Arr / Pet
│   ├── Exceptions/                     # Иерархия исключений (1 базовый + 4 дочерних)
│   ├── Laravel/                        # ServiceProvider · Facade · команды Artisan
│   ├── ThinkPHP/                       # Service · Facade · команды
│   ├── Webman/                         # Service · установочный скрипт
│   ├── Hyperf/                         # ConfigProvider · пул корутин · команды
│   ├── Yii2/                           # Компонент приложения · авторегистрация Bootstrap
│   └── Yii3/                           # Удобная точка входа (регистрируется через config/ из корня)
├── config/                             # Yii3 config-plugin: params.php / di.php
├── tests/                              # Тесты PHPUnit, структура каталогов повторяет src
├── docs/                               # Схемы и документация
└── composer.json
```

## Архитектура

![Архитектура clickhouse-php: слой входа, слой сборки, слой клиента, слой пула соединений, транспортный слой, слой поддержки](architecture.svg)

Сверху вниз — шесть слоёв, каждый слой зависит только от абстрактного интерфейса слоя ниже:

| Слой | Ответственность | Ключевые типы |
|----|------|----------|
| Слой входа | Фасад и адаптеры фреймворков | `ClickHouse`, шесть адаптеров фреймворков |
| Слой сборки | Сборка запросов и DDL, без ввода-вывода | `Query\Builder`, `Schema\Builder`, `ORM\Model`, `Migration\Migrator` |
| Слой клиента | Управление соединениями и точка выполнения | `Manager`, `HttpClient`, `PooledClient` |
| Слой пула | Переиспользование соединений и лимит параллелизма | `PoolInterface`, `AbstractPool`, `NoPool` |
| Транспортный слой | Кодирование протокола и отображение ошибок | `HttpTransport` |
| Слой поддержки | Конфигурация, экранирование, исключения, логи | `Support\*`, `Exceptions\*`, PSR-3 `LoggerInterface` |

## Возможности

![Возможности clickhouse-php: конструктор запросов, Schema Builder, система миграций, ORM, пул соединений, интеграция с фреймворками](features.svg)

## Жизненный цикл

![Жизненный цикл clickhouse-php: девять шагов запроса, ветки исключений и жизненный цикл миграций](lifecycle.svg)

## Установка

```bash
composer require erikwang2013/clickhouse-php
```

- PHP >= 8.0 (проверено на 8.0–8.6; CI покрывает PHP 8.6)
- Расширение: `mbstring`
- Зависимости: `guzzlehttp/guzzle ^7.0 || ^8.0`, `psr/log ^3.0`

Запуск тестов: `composer test` (или `vendor/bin/phpunit --no-coverage`) — 469 тестов, 1025 проверок, все проходят на PHP 8.5 и 8.6.

## Быстрый старт

### Автономное использование (чистый PHP)

Без каких-либо фреймворков. Инициализация через переменные окружения `CLICKHOUSE_*` — одной строкой:

```php
use Erikwang2013\ClickHouse\ClickHouse;

ClickHouse::bootstrap();   // эквивалентно ClickHouse::setManager(Manager::fromEnv())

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

Настройки, которые не покрываются переменными окружения (несколько соединений, параметры пула), передаются явно через `Manager`:

```php
use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;

// Конфигурация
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
            'https'    => false,         // true — по HTTPS
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
];

// Инициализация
$manager = new Manager($config);
ClickHouse::setManager($manager);

// Запрос
$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}

// Сырой SQL
$result = ClickHouse::query('SELECT count(*) AS cnt FROM logs WHERE date = ?', ['2024-01-01']);
echo $result->first()['cnt'];

// Агрегация
$count = ClickHouse::table('logs')->where('level', 'error')->count();
$avgDuration = ClickHouse::table('logs')->avg('duration');
```

### Вставка данных

```php
// Одна строка
ClickHouse::table('logs')->insert([
    'date'      => '2024-01-01',
    'level'     => 'info',
    'message'   => 'hello',
    'duration'  => 12.5,
]);

// Пакетно
ClickHouse::table('logs')->insert([
    ['date' => '2024-01-01', 'level' => 'info',  'message' => 'a', 'duration' => 1.2],
    ['date' => '2024-01-02', 'level' => 'error', 'message' => 'b', 'duration' => 3.4],
]);
```

### Создание таблицы (Schema Builder)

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

// Удаление таблицы
ClickHouse::schema()->drop('logs');

// Изменение таблицы
ClickHouse::schema()->alter('logs', function ($table) {
    $table->nullable('source', 'String');
});
```

### Миграции

Создайте файл миграции (например, `2026_05_27_000000_create_logs_table.php`):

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

Запуск миграций:

```php
use Erikwang2013\ClickHouse\Migration\Migrator;
use Erikwang2013\ClickHouse\Migration\Repository;

$client = ClickHouse::getManager()->connection();
$repository = new Repository($client);
$migrator = new Migrator($client, $repository, '/path/to/migrations');

$migrator->install();   // создать журнал миграций
$migrator->run();       // выполнить ожидающие миграции
$migrator->rollback();  // откатить последнюю партию
$migrator->refresh();   // откатить и выполнить заново
```

### ORM

```php
use Erikwang2013\ClickHouse\ORM\Model;

class Log extends Model
{
    protected string $table = 'logs';
    protected string $connection = 'default';
}

// Запрос
$logs = Log::where('level', 'error')
    ->orderBy('timestamp', 'desc')
    ->limit(50)
    ->get();

// Поиск одной записи
$log = Log::find(123);

// Агрегация
$total = Log::where('date', '>=', '2024-01-01')->count();

// Пакетная вставка
Log::insert([
    ['date' => '2024-01-01', 'level' => 'info'],
    ['date' => '2024-01-02', 'level' => 'error'],
]);
```

### Несколько соединений

```php
$config = [
    'default' => 'default',
    'connections' => [
        'default' => ['driver' => 'http', 'host' => 'ch1.example.com', 'port' => 8123],
        'analytics' => ['driver' => 'http', 'host' => 'ch2.example.com', 'port' => 8123],
    ],
];

$manager = new Manager($config);

// Использование указанного соединения
ClickHouse::connection('analytics')->table('events')->get();
ClickHouse::table('events', 'analytics')->get();
```

## Интеграция с фреймворками

### Laravel

Файл конфигурации публикуется автоматически, Composer сам находит ServiceProvider.

```bash
php artisan vendor:publish --tag=clickhouse-config
```

```php
use Erikwang2013\ClickHouse\Laravel\Facades\ClickHouse;

ClickHouse::table('logs')->where('level', 'error')->get();
```

Команды Artisan:

```bash
php artisan clickhouse:table-list
php artisan clickhouse:migration:install
php artisan clickhouse:migration:run
```

### ThinkPHP

Зарегистрируйте сервис в `app/service.php`:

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

После регистрации контейнер связывает `clickhouse` с экземпляром `Manager`; если в приложении нет `config/clickhouse.php`, используется конфигурация пакета по умолчанию (читает переменные окружения `CLICKHOUSE_*`), а сам файл можно скопировать в `config/clickhouse.php` приложения для переопределения. Проверено на ThinkPHP 8.1: обнаружение сервисов и команда `clickhouse:table-list`.

### Webman

При установке в качестве плагина Webman конфигурация копируется в `config/plugin/erikwang2013/clickhouse-php/app.php` и загружается автоматически. Если она не скопирована, скопируйте `vendor/erikwang2013/clickhouse-php/src/Webman/config/clickhouse.php` туда вручную или используйте переменные окружения `CLICKHOUSE_*`.

```php
use Erikwang2013\ClickHouse\Webman\ClickHouseService;

ClickHouseService::table('logs')->where('level', 'error')->get();
```

### Hyperf

Обнаруживается автоматически через `ConfigProvider`, поддерживает внедрение зависимостей и пул корутин.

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

Одной строки bootstrap достаточно для подключения без конфигурации (читает переменные окружения `CLICKHOUSE_*`), работает и в web, и в console:

```php
// config/web.php, config/console.php
'bootstrap' => ['Erikwang2013\ClickHouse\Yii2\Bootstrap'],
```

Можно и как обычно зарегистрировать компонентом приложения, задав параметры соединения самому:

```php
// config/web.php
'components' => [
    'clickhouse' => [
        'class' => \Erikwang2013\ClickHouse\Yii2\ClickHouse::class,
        'config' => require __DIR__ . '/clickhouse.php',   // массив конфигурации Manager, см. «Справочник по конфигурации»
    ],
],
```

```php
Yii::$app->clickhouse->table('logs')->where('level', 'error')->get();
ClickHouse::table('logs')->get();   // статический фасад: доступен после инициализации компонента
```

Обе точки входа используют один и тот же Manager; если `config` пустой, читаются переменные окружения `CLICKHOUSE_*`.

### Yii3

Пакет уже содержит `config/params.php` и `config/di.php`; с установленным `yiisoft/config` они подключаются автоматически, регистрировать ничего не нужно.

```php
// config/params.php приложения переопределяет параметры соединения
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

Для нескольких соединений, пула или низкоуровневого клиента внедряйте `Erikwang2013\ClickHouse\Client\Manager` (он тоже зарегистрирован).

## Справочник по конструктору запросов

| Метод | Описание |
|------|------|
| `table($name)` / `from($name)` | Указать имя таблицы |
| `select([...])` / `selectRaw($expr)` | Столбцы SELECT. Имена столбцов в `select()` оборачиваются в бэктики (так можно использовать зарезервированные слова вроде `` `order` ``), в алиасе `id as uid` бэктиками обёрнута каждая часть отдельно; для функций и подзапросов используйте `selectRaw()` или `Expression` |
| `where($col, $op, $val)` | Условие (при 2 аргументах `$op` по умолчанию `=`). При значении `null` автоматически превращается в `IS NULL` / `IS NOT NULL` |
| `orWhere($col, $op, $val)` | Условие OR |
| `whereIn($col, $arr)` / `whereNotIn($col, $arr)` | IN / NOT IN |
| `whereBetween($col, [$min, $max])` | BETWEEN |
| `whereNull($col)` / `whereNotNull($col)` | IS NULL / IS NOT NULL |
| `whereRaw($sql)` | Сырой WHERE (не передавайте пользовательский ввод) |
| `prewhere($col, $op, $val)` | PREWHERE, идёт перед WHERE (самое эффективное отсечение сканирования в ClickHouse) |
| `orderBy($col, $dir)` | Сортировка (по умолчанию ASC) |
| `groupBy(...$cols)` | Группировка |
| `having($col, $op, $val)` / `havingRaw($sql)` | HAVING, идёт после GROUP BY. В `having()` имя столбца трактуется как идентификатор и экранируется, поэтому для агрегатных условий (например, `count() > 100`) используйте `havingRaw()` или `new Expression('count()')` |
| `limit($n)` / `offset($n)` | Пагинация |
| `final()` | Дедупликация при чтении (ReplacingMergeTree и подобные) |
| `sample($ratio)` | Сэмплирование SAMPLE, например `sample(0.1)` |
| `settings([...])` | SETTINGS на уровне запроса, например `settings(['max_execution_time' => 30])` |
| `count()` / `sum($col)` / `avg($col)` / `min($col)` / `max($col)` | Агрегация |
| `insert($data)` | Вставка (одна строка или пакет). В одной партии у всех строк должен быть одинаковый набор столбцов: если столбцов не хватает или их больше, будет ошибка (иначе значения записались бы не на свои места) |
| `delete()` | Удаление (компилируется в `ALTER TABLE ... DELETE`, **обязательно с WHERE**, иначе исключение) |
| `get()` | Выполнить запрос, вернуть Result |
| `first()` | Вернуть первую запись |
| `toSql()` | Получить сгенерированный SQL |

### Большие результаты и потоковое чтение

`get()` разбирает весь результат в PHP-массив, поэтому памяти уходит примерно в 7 раз больше объёма ответа (замер на узкой таблице из 5 столбцов: 93 B на строку в ответе → 677 B на строку после разбора, около 73 MB на 100 000 строк). При больших объёмах используйте `stream()` — построчное потребление, память не зависит от размера результата:

```php
use Erikwang2013\ClickHouse\Client\StreamingClientInterface;

$client = ClickHouse::client();           // нужен низкоуровневый клиент — берите его (connection() возвращает конструктор)
if ($client instanceof StreamingClientInterface) {
    foreach ($client->stream('SELECT * FROM logs') as $row) {   // FORMAT JSONEachRow
        echo $row['message'], PHP_EOL;
    }
}

// Запросы со своим FORMAT (CSV/TSV и т. п.) — через raw(), тело ответа как есть
$csv = $client->raw('SELECT * FROM logs FORMAT CSV');
```

В режиме пула `stream()` тоже работает: соединение возвращается в пул, когда генератор дочитан до конца (или уничтожен досрочным `break`).

### Входные точки для сырого SQL

Следующие точки входа — каналы сырого SQL со **вставкой как есть**: передать туда пользовательский ввод равносильно тому, чтобы отдать базу данных в чужие руки: `selectRaw()`, `whereRaw()`, `havingRaw()`, `new Expression($sql)`, значения `Blueprint::settings()`, а также строки типов столбцов вида `$table->string('col')` (`array($name, $type)`). Сами идентификаторы и значения экранируются (имена столбцов — бэктиками, значения — по типу), но с фрагментами сырого SQL не делается ничего.

`Expression` можно передавать в `select()` (положив в массив), `where()`, `prewhere()`, `having()`, `orderBy()`, `groupBy()` — для выражений вроде `rand()`, `toStartOfHour(ts)`.

## Типы столбцов Schema

| Метод | Тип ClickHouse |
|------|----------------|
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

## Справочник по конфигурации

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

О пуле соединений: конфигурация `pool` действует только при **наличии доступного корутинного канала** (Swoole / Swow / Workerman); в синхронных средах вроде FPM она игнорируется и соединение идёт напрямую, лимит параллелизма при этом не появится. Кроме того, HTTP-драйвер работает через синхронный Guzzle, так что реальная выгода пула — «ограничение числа одновременных соединений + переиспользование объектов соединений», и **неблокирующим он сам по себе не станет** — для настоящей неблокируемости нужно самому включить curl-хук Swoole (`Swoole\Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL)`, его нет в `SWOOLE_HOOK_ALL`) или подключить CoroutineHandler из hyperf/guzzle. Драйвер пула можно задать явно через `pool.driver`: `swoole|swow|workerman|none`.

## Переменные окружения

| Переменная | По умолчанию | Описание |
|------|--------|------|
| `CLICKHOUSE_CONNECTION` | default | Имя соединения по умолчанию |
| `CLICKHOUSE_HOST` | localhost | Адрес хоста |
| `CLICKHOUSE_PORT` | 8123 | Порт HTTP |
| `CLICKHOUSE_DB` | default | Имя базы данных |
| `CLICKHOUSE_USER` | default | Имя пользователя |
| `CLICKHOUSE_PASS` | — | Пароль |
| `CLICKHOUSE_TIMEOUT` | 30 | Таймаут соединения (сек) |
| `CLICKHOUSE_HTTPS` | false | Использовать HTTPS (при false пароль передаётся открытым текстом) |
| `CLICKHOUSE_DRIVER` | http | Тип драйвера |
| `CLICKHOUSE_POOL_MIN` | 2 | Минимум соединений |
| `CLICKHOUSE_POOL_MAX` | 16 | Максимум соединений |
| `CLICKHOUSE_POOL_TIMEOUT` | 5.0 | Таймаут получения соединения (сек) |

В чистом PHP эти переменные читают `ClickHouse::bootstrap()` / `Manager::fromEnv()`; конфигурационные файлы всех шести фреймворков используют тот же набор имён переменных (включая `CLICKHOUSE_HTTPS`).

## Обработка исключений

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
    // проблемы соединения или таймаута
} catch (QueryException $e) {
    echo $e->getMessage();
    echo $e->getSql();      // исходный SQL
} catch (ClickHouseException $e) {
    // прочие исключения
}
```

## Поддержать проект

| WeChat | Alipay |
|------|--------|
| ![WeChat Pay](../../weixinpay.png) | ![Alipay](../../alipay.png) |

Спасибо за поддержку!

## Лицензия

MIT License.  Copyright (c) 2026 erik [erik@erik.xyz](mailto:erik@erik.xyz) — https://erik.xyz
