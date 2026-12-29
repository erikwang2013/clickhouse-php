# clickhouse-php

Cliente ClickHouse para PHP. Por defecto se comunica a través de la interfaz HTTP de ClickHouse (puerto 8123); incluye query builder, Schema Builder, sistema de migraciones y ORM, con adaptadores para Laravel, ThinkPHP, Webman, Hyperf, Yii2 y Yii3.

Desacoplamiento por capas: `Manager → ClientInterface → PoolInterface → TransportInterface`; la forma del cliente, el connection pool y el protocolo de transporte se programan contra interfaces y todos son reemplazables.

[简体中文](../../../README.md) | [English](../../../README_EN.md) | [한국어](../ko/README.md) | [Русский](../ru/README.md) | [Deutsch](../de/README.md) | [Français](../fr/README.md) | **Español** | [Português](../pt/README.md) | [हिन्दी](../hi/README.md) | [العربية](../ar/README.md) | [বাংলা](../bn/README.md) | [Bahasa Indonesia](../id/README.md) | [日本語](../ja/README.md)

![Mascota del proyecto clickhouse-php: un hámster de dibujos animados con bufanda morada](../../pet.svg)

## Estructura del proyecto

```
clickhouse-php/
├── src/
│   ├── ClickHouse.php                  # Punto de entrada de la fachada estática
│   ├── Install.php                     # entrada de instalación/desinstalación del plugin Webman
│   ├── Client/                         # Capa de cliente: multiconexión, modo directo / agrupado
│   │   ├── ClientInterface.php         # query / select / insert / ping
│   │   ├── Manager.php                 # Gestión multiconexión, carga diferida + caché de instancias
│   │   ├── HttpClient.php              # Cliente directo: ensambla el SQL y analiza la respuesta
│   │   └── PooledClient.php            # Cliente agrupado: toma y devuelve la conexión solo
│   ├── Query/                          # Query builder
│   │   ├── Builder.php                 # API en cadena y punto de entrada de agregados
│   │   ├── Grammar.php                 # Compilación de la sintaxis SELECT / DELETE
│   │   ├── Expression.php              # Expresiones nativas
│   │   └── Result.php                  # Conjunto de resultados de solo lectura
│   ├── Schema/                         # Schema Builder
│   │   ├── Builder.php                 # create / alter / drop / consulta de metadatos
│   │   ├── Blueprint.php               # Recolección de columnas y parámetros del motor
│   │   ├── Column.php                  # Definición de columnas
│   │   └── Grammar.php                 # Compilación de la sintaxis DDL
│   ├── Migration/                      # Sistema de migraciones
│   │   ├── Migration.php               # Clase base de migración
│   │   ├── Migrator.php                # run / rollback / refresh
│   │   └── Repository.php              # Lectura/escritura de la tabla de registros y espera de mutation
│   ├── ORM/                            # ORM
│   │   ├── Model.php                   # Clase base ActiveRecord
│   │   └── Collection.php              # Colección de modelos de solo lectura
│   ├── Pool/                           # Connection pool
│   │   ├── PoolInterface.php           # get / put / stats / close
│   │   ├── AbstractPool.php            # Lógica común del pool (conteo, timeout, rellenado)
│   │   ├── SwoolePool.php              # Canal de corrutinas de Swoole
│   │   ├── SwowPool.php                # Canal de corrutinas de Swow
│   │   ├── WorkermanPool.php           # Canal de corrutinas de Workerman
│   │   └── NoPool.php                  # Modo tradicional FPM
│   ├── Transport/                      # Capa de transporte
│   │   ├── TransportInterface.php      # send / close
│   │   └── HttpTransport.php           # Guzzle HTTP, enlace de parámetros y FORMAT JSON
│   ├── Support/                        # Config / Quoter / Arr / Pet
│   ├── Exceptions/                     # Jerarquía de excepciones (1 clase base + 4 subclases)
│   ├── Laravel/                        # ServiceProvider · Facade · comandos Artisan
│   ├── ThinkPHP/                       # Service · Facade · comandos
│   ├── Webman/                         # Service · script de instalación
│   ├── Hyperf/                         # ConfigProvider · pool de corrutinas · comandos
│   ├── Yii2/                           # Componente de aplicación · registro automático del Bootstrap
│   └── Yii3/                           # Entrada simplificada (registrada en la DI desde config/ en la raíz)
├── config/                             # config-plugin de Yii3: params.php / di.php
├── tests/                              # Pruebas PHPUnit, directorios isomorfos a src
├── docs/                               # Diagramas y documentación
└── composer.json
```

## Diseño de arquitectura

![Diseño de arquitectura de clickhouse-php: capa de entrada, capa de construcción, capa de cliente, capa de pool de conexiones, capa de transporte, capa de soporte](architecture.svg)

Se divide de arriba abajo en seis capas, y cada capa solo depende de la interfaz abstracta de la capa inferior:

| Capa | Responsabilidad | Tipos clave |
|----|------|----------|
| Capa de entrada | Fachada y adaptadores de framework | `ClickHouse`, seis adaptadores de framework |
| Capa de construcción | Ensambla consultas y DDL, sin generar IO | `Query\Builder`, `Schema\Builder`, `ORM\Model`, `Migration\Migrator` |
| Capa de cliente | Gestión multiconexión y punto de entrada de ejecución | `Manager`, `HttpClient`, `PooledClient` |
| Capa de pool de conexiones | Reutilización de conexiones y límite de concurrencia | `PoolInterface`, `AbstractPool`, `NoPool` |
| Capa de transporte | Códec del protocolo y mapeo de errores | `HttpTransport` |
| Capa de soporte | Configuración, escape, excepciones, logs | `Support\*`, `Exceptions\*`, PSR-3 `LoggerInterface` |

## Diseño de funcionalidades

![Diseño de funcionalidades de clickhouse-php: query builder, Schema Builder, sistema de migraciones, ORM, connection pool, integración con frameworks](features.svg)

## Ciclo de vida

![Ciclo de vida de clickhouse-php: los nueve pasos de una consulta, las ramas de excepción y el ciclo de vida de las migraciones](lifecycle.svg)

## Instalación

```bash
composer require erikwang2013/clickhouse-php
```

- PHP >= 8.0 (verificado en 8.0–8.6; la CI cubre PHP 8.6)
- Extensión: `mbstring`
- Dependencias: `guzzlehttp/guzzle ^7.0 || ^8.0`, `psr/log ^3.0`

Ejecutar las pruebas: `composer test` (o `vendor/bin/phpunit --no-coverage`), 469 pruebas y 1025 aserciones, todas en verde en PHP 8.5 y 8.6.

## Inicio rápido

### Uso independiente (PHP nativo)

Sin depender de ningún framework. Se inicializa con las variables de entorno `CLICKHOUSE_*`, en una sola línea:

```php
use Erikwang2013\ClickHouse\ClickHouse;

ClickHouse::bootstrap();   // Equivale a ClickHouse::setManager(Manager::fromEnv())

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

La configuración que las variables de entorno no cubren (multiconexión, ajuste del connection pool) se pasa explícitamente con `Manager`:

```php
use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;

// Configuración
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
            'https'    => false,         // true usa HTTPS
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
];

// Inicialización
$manager = new Manager($config);
ClickHouse::setManager($manager);

// Consulta
$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}

// SQL nativo
$result = ClickHouse::query('SELECT count(*) AS cnt FROM logs WHERE date = ?', ['2024-01-01']);
echo $result->first()['cnt'];

// Agregados
$count = ClickHouse::table('logs')->where('level', 'error')->count();
$avgDuration = ClickHouse::table('logs')->avg('duration');
```

### Insertar datos

```php
// Una fila
ClickHouse::table('logs')->insert([
    'date'      => '2024-01-01',
    'level'     => 'info',
    'message'   => 'hello',
    'duration'  => 12.5,
]);

// Por lotes
ClickHouse::table('logs')->insert([
    ['date' => '2024-01-01', 'level' => 'info',  'message' => 'a', 'duration' => 1.2],
    ['date' => '2024-01-02', 'level' => 'error', 'message' => 'b', 'duration' => 3.4],
]);
```

### Crear tablas (Schema Builder)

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

// Eliminar tabla
ClickHouse::schema()->drop('logs');

// Modificar tabla
ClickHouse::schema()->alter('logs', function ($table) {
    $table->nullable('source', 'String');
});
```

### Migraciones de datos

Crea un archivo de migración (por ejemplo `2026_05_27_000000_create_logs_table.php`):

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

Ejecutar las migraciones:

```php
use Erikwang2013\ClickHouse\Migration\Migrator;
use Erikwang2013\ClickHouse\Migration\Repository;

$client = ClickHouse::getManager()->connection();
$repository = new Repository($client);
$migrator = new Migrator($client, $repository, '/path/to/migrations');

$migrator->install();   // Crea la tabla de registros de migraciones
$migrator->run();       // Ejecuta las migraciones pendientes
$migrator->rollback();  // Revierte el último lote
$migrator->refresh();   // Revierte y vuelve a ejecutar
```

### ORM

```php
use Erikwang2013\ClickHouse\ORM\Model;

class Log extends Model
{
    protected string $table = 'logs';
    protected string $connection = 'default';
}

// Consulta
$logs = Log::where('level', 'error')
    ->orderBy('timestamp', 'desc')
    ->limit(50)
    ->get();

// Buscar un registro
$log = Log::find(123);

// Agregados
$total = Log::where('date', '>=', '2024-01-01')->count();

// Inserción por lotes
Log::insert([
    ['date' => '2024-01-01', 'level' => 'info'],
    ['date' => '2024-01-02', 'level' => 'error'],
]);
```

### Multiconexión

```php
$config = [
    'default' => 'default',
    'connections' => [
        'default' => ['driver' => 'http', 'host' => 'ch1.example.com', 'port' => 8123],
        'analytics' => ['driver' => 'http', 'host' => 'ch2.example.com', 'port' => 8123],
    ],
];

$manager = new Manager($config);

// Usar una conexión concreta
ClickHouse::connection('analytics')->table('events')->get();
ClickHouse::table('events', 'analytics')->get();
```

## Integración con frameworks

### Laravel

El archivo de configuración se publica automáticamente y Composer descubre el ServiceProvider por su cuenta.

```bash
php artisan vendor:publish --tag=clickhouse-config
```

```php
use Erikwang2013\ClickHouse\Laravel\Facades\ClickHouse;

ClickHouse::table('logs')->where('level', 'error')->get();
```

Comandos Artisan:

```bash
php artisan clickhouse:table-list
php artisan clickhouse:migration:install
php artisan clickhouse:migration:run
```

### ThinkPHP

Registra el servicio en `app/service.php`:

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

Tras el registro, el contenedor enlaza `clickhouse` con la instancia de `Manager`; si la aplicación no tiene `config/clickhouse.php` se usa la configuración predeterminada del paquete (lee las variables de entorno `CLICKHOUSE_*`), y puede copiarse ese archivo a `config/clickhouse.php` de la aplicación para sobrescribirla. Verificado en ThinkPHP 8.1 con el descubrimiento de servicios y el comando `clickhouse:table-list`.

### Webman

Al instalar como plugin de Webman, la configuración se copia a `config/plugin/erikwang2013/clickhouse-php/app.php` y se carga automáticamente. Si no se copió, copia manualmente `vendor/erikwang2013/clickhouse-php/src/Webman/config/clickhouse.php` a esa ruta o usa las variables de entorno `CLICKHOUSE_*`.

```php
use Erikwang2013\ClickHouse\Webman\ClickHouseService;

ClickHouseService::table('logs')->where('level', 'error')->get();
```

### Hyperf

Se descubre automáticamente mediante `ConfigProvider`; admite inyección de dependencias y pool de conexiones de corrutinas.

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

Basta una línea en `bootstrap` para integrarlo sin configuración (usa las variables de entorno `CLICKHOUSE_*`), y funciona tanto en web como en console:

```php
// config/web.php, config/console.php
'bootstrap' => ['Erikwang2013\ClickHouse\Yii2\Bootstrap'],
```

También puedes registrarlo como componente de aplicación y darle tus propios parámetros de conexión:

```php
// config/web.php
'components' => [
    'clickhouse' => [
        'class' => \Erikwang2013\ClickHouse\Yii2\ClickHouse::class,
        'config' => require __DIR__ . '/clickhouse.php',   // Array de configuración del Manager, ver «Referencia de configuración»
    ],
],
```

```php
Yii::$app->clickhouse->table('logs')->where('level', 'error')->get();
ClickHouse::table('logs')->get();   // Fachada estática: también disponible tras inicializar el componente
```

Ambas entradas comparten el mismo Manager; si `config` queda vacío, se leen las variables de entorno `CLICKHOUSE_*`.

### Yii3

El paquete incluye `config/params.php` y `config/di.php`; si tienes `yiisoft/config` instalado se fusionan automáticamente, sin necesidad de registrarlos.

```php
// En la aplicación, config/params.php sobrescribe los parámetros de conexión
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

Si necesitas varias conexiones, un pool de conexiones o el cliente de bajo nivel, inyecta `Erikwang2013\ClickHouse\Client\Manager` (también registrado).

## Referencia del query builder

| Método | Descripción |
|------|------|
| `table($name)` / `from($name)` | Especifica el nombre de la tabla |
| `select([...])` / `selectRaw($expr)` | Columnas del SELECT. `select()` cita los nombres de columna con backticks (permite palabras reservadas como `` `order` ``) y en el alias `id as uid` cita cada lado por separado; para funciones o subconsultas usa `selectRaw()` o `Expression` |
| `where($col, $op, $val)` | Condición (con 2 argumentos, `$op` es `=` por defecto). Si el valor es `null`, se convierte automáticamente en `IS NULL` / `IS NOT NULL` |
| `orWhere($col, $op, $val)` | Condición OR |
| `whereIn($col, $arr)` / `whereNotIn($col, $arr)` | IN / NOT IN |
| `whereBetween($col, [$min, $max])` | BETWEEN |
| `whereNull($col)` / `whereNotNull($col)` | IS NULL / IS NOT NULL |
| `whereRaw($sql)` | WHERE nativo (no le pases entrada del usuario) |
| `prewhere($col, $op, $val)` | PREWHERE, se coloca antes del WHERE (el recorte de escaneo más eficaz de ClickHouse) |
| `orderBy($col, $dir)` | Ordenación (ASC por defecto) |
| `groupBy(...$cols)` | Agrupación |
| `having($col, $op, $val)` / `havingRaw($sql)` | HAVING, se coloca después del GROUP BY. `having()` trata el nombre de columna como identificador, así que para condiciones de agregado (por ejemplo `count() > 100`) usa `havingRaw()` o `new Expression('count()')` |
| `limit($n)` / `offset($n)` | Paginación |
| `final()` | Fusión con deduplicación al leer (ReplacingMergeTree y similares) |
| `sample($ratio)` | Muestreo SAMPLE, por ejemplo `sample(0.1)` |
| `settings([...])` | SETTINGS a nivel de consulta, por ejemplo `settings(['max_execution_time' => 30])` |
| `count()` / `sum($col)` / `avg($col)` / `min($col)` / `max($col)` | Agregados |
| `insert($data)` | Inserción (una fila o por lotes). Todas las filas del mismo lote deben tener las mismas columnas; si falta alguna o sobra, da error directamente (así los valores no se escriben desalineados por posición) |
| `delete()` | Eliminación (se compila a `ALTER TABLE ... DELETE`; **requiere WHERE obligatoriamente**, si no, lanza una excepción) |
| `get()` | Ejecuta la consulta y devuelve un Result |
| `first()` | Devuelve el primer registro |
| `toSql()` | Obtiene el SQL generado |

### Conjuntos de resultados grandes y lectura en streaming

`get()` analiza todo el conjunto de resultados como un array de PHP, y la memoria consumida ronda 7 veces el tamaño de la respuesta (medido en una tabla estrecha de 5 columnas: 93 B/fila de carga útil → 677 B/fila ya decodificada; 100 000 filas ≈ 73 MB). Con volúmenes grandes, consume fila a fila con `stream()`: la memoria no depende del tamaño del resultado:

```php
use Erikwang2013\ClickHouse\Client\StreamingClientInterface;

$client = ClickHouse::client();           // Úsalo cuando necesites el cliente subyacente (connection() devuelve el constructor)
if ($client instanceof StreamingClientInterface) {
    foreach ($client->stream('SELECT * FROM logs') as $row) {   // FORMAT JSONEachRow
        echo $row['message'], PHP_EOL;
    }
}

// Para consultas con FORMAT propio (CSV/TSV, etc.) usa raw(): devuelve el cuerpo de la respuesta tal cual
$csv = $client->raw('SELECT * FROM logs FORMAT CSV');
```

En modo pool, `stream()` también funciona: la conexión se devuelve cuando el generador se agota (o cuando se destruye si haces `break` antes de tiempo).

### Entradas de SQL nativo

Las siguientes entradas son canales de SQL nativo que se **concatenan tal cual**: pasarles entrada del usuario equivale a entregar la base de datos. Son los valores de `selectRaw()`, `whereRaw()`, `havingRaw()`, `new Expression($sql)` y `Blueprint::settings()`, además de las cadenas de tipo de columna como `$table->string('col')` (`array($name, $type)`). Los identificadores y los valores sí se escapan (los nombres de columna con backticks y los valores según su tipo), pero los fragmentos de SQL nativo no se procesan de ninguna forma.

`Expression` se puede pasar a `select()` (dentro del array), `where()`, `prewhere()`, `having()`, `orderBy()` y `groupBy()`, para expresiones como `rand()` o `toStartOfHour(ts)`.

## Tipos de columna de Schema

| Método | Tipo de ClickHouse |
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

## Referencia de configuración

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

Sobre el connection pool: la configuración `pool` solo surte efecto cuando **hay un canal de corrutinas disponible** (Swoole / Swow / Workerman); en entornos síncronos como FPM se ignora y se conecta directo, sin imponerte un límite de concurrencia. Además, el driver HTTP usa Guzzle síncrono, así que el beneficio real del pool es «limitar el número de conexiones concurrentes + reutilizar objetos de conexión» y **no pasa a no bloqueante por sí solo** — para que lo sea de verdad hay que activar el hook de curl de Swoole (`Swoole\Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL)`, que no está dentro de `SWOOLE_HOOK_ALL`) o integrar el CoroutineHandler de hyperf/guzzle. Puedes indicar `swoole|swow|workerman|none` explícitamente con `pool.driver`.

## Variables de entorno

| Variable | Valor predeterminado | Descripción |
|------|--------|------|
| `CLICKHOUSE_CONNECTION` | default | Nombre de la conexión por defecto |
| `CLICKHOUSE_HOST` | localhost | Dirección del host |
| `CLICKHOUSE_PORT` | 8123 | Puerto HTTP |
| `CLICKHOUSE_DB` | default | Nombre de la base de datos |
| `CLICKHOUSE_USER` | default | Nombre de usuario |
| `CLICKHOUSE_PASS` | — | Contraseña |
| `CLICKHOUSE_TIMEOUT` | 30 | Timeout de conexión (segundos) |
| `CLICKHOUSE_HTTPS` | false | Si se usa HTTPS (con false la contraseña viaja en texto plano) |
| `CLICKHOUSE_DRIVER` | http | Tipo de driver |
| `CLICKHOUSE_POOL_MIN` | 2 | Número mínimo de conexiones |
| `CLICKHOUSE_POOL_MAX` | 16 | Número máximo de conexiones |
| `CLICKHOUSE_POOL_TIMEOUT` | 5.0 | Timeout al tomar una conexión (segundos) |

En PHP nativo, `ClickHouse::bootstrap()` / `Manager::fromEnv()` leen las variables anteriores; los archivos de configuración de los seis frameworks usan los mismos nombres de variable (incluida `CLICKHOUSE_HTTPS`).

## Manejo de excepciones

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
    // Problemas de conexión o de timeout
} catch (QueryException $e) {
    echo $e->getMessage();
    echo $e->getSql();      // SQL original
} catch (ClickHouseException $e) {
    // Otras excepciones
}
```

## Apoya el proyecto

| WeChat | Alipay |
|------|--------|
| ![WeChat Pay](../../weixinpay.png) | ![Alipay](../../alipay.png) |

¡Gracias por tu apoyo!

## Licencia

MIT License.  Copyright (c) 2026 erik [erik@erik.xyz](mailto:erik@erik.xyz) — https://erik.xyz
