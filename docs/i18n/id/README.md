# clickhouse-php

Klien ClickHouse untuk PHP. Secara default berkomunikasi melalui antarmuka ClickHouse HTTP (port 8123), dilengkapi query builder, Schema Builder, sistem migrasi, dan ORM bawaan, serta mendukung Laravel, ThinkPHP, Webman, Hyperf, Yii2, dan Yii3.

Dekopel berlapis: `Manager → ClientInterface → PoolInterface → TransportInterface`, di mana bentuk klien, connection pool, dan protokol transport masing-masing menghadap antarmuka sehingga dapat diganti.

[简体中文](../../../README.md) | [English](../../../README_EN.md) | [한국어](../ko/README.md) | [Русский](../ru/README.md) | [Deutsch](../de/README.md) | [Français](../fr/README.md) | [Español](../es/README.md) | [Português](../pt/README.md) | [हिन्दी](../hi/README.md) | [العربية](../ar/README.md) | [বাংলা](../bn/README.md) | **Bahasa Indonesia** | [日本語](../ja/README.md)

![Maskot proyek clickhouse-php: hamster kartun dengan syal ungu](../../pet.svg)

## Struktur Proyek

```
clickhouse-php/
├── src/
│   ├── ClickHouse.php                  # Pintu masuk facade statis
│   ├── Install.php                     # entri pemasangan/uninstal plugin Webman
│   ├── Client/                         # Lapisan klien: multi-koneksi, mode langsung / pool
│   │   ├── ClientInterface.php         # query / select / insert / ping
│   │   ├── Manager.php                 # Manajemen multi-koneksi, lazy load + cache instans
│   │   ├── HttpClient.php              # Klien langsung, menyusun SQL dan mengurai respons
│   │   └── PooledClient.php            # Klien pool, otomatis mengambil dan mengembalikan koneksi
│   ├── Query/                          # Query builder
│   │   ├── Builder.php                 # API berantai dan pintu masuk agregasi
│   │   ├── Grammar.php                 # Kompilasi sintaks SELECT / DELETE
│   │   ├── Expression.php              # Ekspresi mentah
│   │   └── Result.php                  # Himpunan hasil hanya-baca
│   ├── Schema/                         # Schema Builder
│   │   ├── Builder.php                 # create / alter / drop / kueri metadata
│   │   ├── Blueprint.php               # Pengumpulan kolom dan parameter engine
│   │   ├── Column.php                  # Definisi kolom
│   │   └── Grammar.php                 # Kompilasi sintaks DDL
│   ├── Migration/                      # Sistem migrasi
│   │   ├── Migration.php               # Kelas dasar migrasi
│   │   ├── Migrator.php                # run / rollback / refresh
│   │   └── Repository.php              # Baca-tulis tabel catatan migrasi dan menunggu mutation
│   ├── ORM/                            # ORM
│   │   ├── Model.php                   # Kelas dasar ActiveRecord
│   │   └── Collection.php              # Koleksi model hanya-baca
│   ├── Pool/                           # Connection pool
│   │   ├── PoolInterface.php           # get / put / stats / close
│   │   ├── AbstractPool.php            # Logika pool bersama (penghitungan, timeout, isi ulang)
│   │   ├── SwoolePool.php              # Kanal korutin Swoole
│   │   ├── SwowPool.php                # Kanal korutin Swow
│   │   ├── WorkermanPool.php           # Kanal korutin Workerman
│   │   └── NoPool.php                  # Mode tradisional FPM
│   ├── Transport/                      # Lapisan transport
│   │   ├── TransportInterface.php      # send / close
│   │   └── HttpTransport.php           # Guzzle HTTP, pengikatan parameter dan FORMAT JSON
│   ├── Support/                        # Config / Quoter / Arr / Pet
│   ├── Exceptions/                     # Hierarki exception (1 kelas dasar + 4 subkelas)
│   ├── Laravel/                        # ServiceProvider · Facade · perintah Artisan
│   ├── ThinkPHP/                       # Service · Facade · perintah
│   ├── Webman/                         # Service · skrip instalasi
│   ├── Hyperf/                         # ConfigProvider · connection pool korutin · perintah
│   ├── Yii2/                           # Komponen aplikasi · pendaftaran otomatis Bootstrap
│   └── Yii3/                           # Pintu masuk praktis (didaftarkan ke DI oleh config/ di root)
├── config/                             # Yii3 config-plugin: params.php / di.php
├── tests/                              # Tes PHPUnit, struktur direktori sama dengan src
├── docs/                               # Diagram desain dan dokumentasi
└── composer.json
```

## Desain Arsitektur

![Desain arsitektur clickhouse-php: lapisan entri, konstruksi, klien, pool, transport, pendukung](architecture.svg)

Terbagi menjadi enam lapisan dari atas ke bawah, setiap lapisan hanya bergantung pada antarmuka abstrak lapisan di bawahnya:

| Lapisan | Tanggung jawab | Tipe kunci |
|----|------|----------|
| Lapisan entri | Facade dan adaptasi framework | `ClickHouse`, enam adaptor framework |
| Lapisan konstruksi | Menyusun query dan DDL, tanpa IO | `Query\Builder`, `Schema\Builder`, `ORM\Model`, `Migration\Migrator` |
| Lapisan klien | Manajemen multi-koneksi dan pintu masuk eksekusi | `Manager`, `HttpClient`, `PooledClient` |
| Lapisan pool | Pemakaian ulang koneksi dan batas konkurensi | `PoolInterface`, `AbstractPool`, `NoPool` |
| Lapisan transport | Enkode-dekode protokol dan pemetaan error | `HttpTransport` |
| Lapisan pendukung | Konfigurasi, escaping, exception, log | `Support\*`, `Exceptions\*`, PSR-3 `LoggerInterface` |

## Desain Fitur

![Desain fitur clickhouse-php: query builder, Schema Builder, sistem migrasi, ORM, connection pool, integrasi framework](features.svg)

## Siklus Hidup

![Siklus hidup clickhouse-php: rantai sembilan langkah query, cabang exception, dan siklus hidup migrasi](lifecycle.svg)

## Instalasi

```bash
composer require erikwang2013/clickhouse-php
```

- PHP >= 8.0 (terverifikasi pada 8.0–8.6; CI mencakup PHP 8.6)
- Ekstensi: `mbstring`
- Dependensi: `guzzlehttp/guzzle ^7.0 || ^8.0`, `psr/log ^3.0`

Jalankan tes: `composer test` (atau `vendor/bin/phpunit --no-coverage`), 469 tes, 1025 asersi, semuanya lulus di PHP 8.5 dan 8.6.

## Mulai Cepat

### Penggunaan Mandiri (PHP native)

Tanpa bergantung pada framework apa pun. Inisialisasi lewat variabel lingkungan `CLICKHOUSE_*`, cukup satu baris:

```php
use Erikwang2013\ClickHouse\ClickHouse;

ClickHouse::bootstrap();   // setara dengan ClickHouse::setManager(Manager::fromEnv())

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

Konfigurasi yang tidak tercakup variabel lingkungan (multi-koneksi, penyetelan connection pool) diteruskan secara eksplisit lewat `Manager`:

```php
use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;

// Konfigurasi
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
            'https'    => false,         // true memakai HTTPS
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
];

// Inisialisasi
$manager = new Manager($config);
ClickHouse::setManager($manager);

// Query
$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}

// SQL mentah
$result = ClickHouse::query('SELECT count(*) AS cnt FROM logs WHERE date = ?', ['2024-01-01']);
echo $result->first()['cnt'];

// Agregasi
$count = ClickHouse::table('logs')->where('level', 'error')->count();
$avgDuration = ClickHouse::table('logs')->avg('duration');
```

### Menyisipkan Data

```php
// Satu baris
ClickHouse::table('logs')->insert([
    'date'      => '2024-01-01',
    'level'     => 'info',
    'message'   => 'hello',
    'duration'  => 12.5,
]);

// Batch
ClickHouse::table('logs')->insert([
    ['date' => '2024-01-01', 'level' => 'info',  'message' => 'a', 'duration' => 1.2],
    ['date' => '2024-01-02', 'level' => 'error', 'message' => 'b', 'duration' => 3.4],
]);
```

### Membuat Tabel (Schema Builder)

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

// Hapus tabel
ClickHouse::schema()->drop('logs');

// Ubah tabel
ClickHouse::schema()->alter('logs', function ($table) {
    $table->nullable('source', 'String');
});
```

### Migrasi Data

Buat berkas migrasi (misalnya `2026_05_27_000000_create_logs_table.php`):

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

Menjalankan migrasi:

```php
use Erikwang2013\ClickHouse\Migration\Migrator;
use Erikwang2013\ClickHouse\Migration\Repository;

$client = ClickHouse::getManager()->connection();
$repository = new Repository($client);
$migrator = new Migrator($client, $repository, '/path/to/migrations');

$migrator->install();   // Membuat tabel catatan migrasi
$migrator->run();       // Menjalankan migrasi yang tertunda
$migrator->rollback();  // Mengembalikan batch terakhir
$migrator->refresh();   // Mengembalikan lalu menjalankan ulang
```

### ORM

```php
use Erikwang2013\ClickHouse\ORM\Model;

class Log extends Model
{
    protected string $table = 'logs';
    protected string $connection = 'default';
}

// Query
$logs = Log::where('level', 'error')
    ->orderBy('timestamp', 'desc')
    ->limit(50)
    ->get();

// Cari satu baris
$log = Log::find(123);

// Agregasi
$total = Log::where('date', '>=', '2024-01-01')->count();

// Sisip batch
Log::insert([
    ['date' => '2024-01-01', 'level' => 'info'],
    ['date' => '2024-01-02', 'level' => 'error'],
]);
```

### Multi-Koneksi

```php
$config = [
    'default' => 'default',
    'connections' => [
        'default' => ['driver' => 'http', 'host' => 'ch1.example.com', 'port' => 8123],
        'analytics' => ['driver' => 'http', 'host' => 'ch2.example.com', 'port' => 8123],
    ],
];

$manager = new Manager($config);

// Memakai koneksi tertentu
ClickHouse::connection('analytics')->table('events')->get();
ClickHouse::table('events', 'analytics')->get();
```

## Integrasi Framework

### Laravel

Berkas konfigurasi dipublikasikan otomatis, Composer menemukan ServiceProvider secara otomatis.

```bash
php artisan vendor:publish --tag=clickhouse-config
```

```php
use Erikwang2013\ClickHouse\Laravel\Facades\ClickHouse;

ClickHouse::table('logs')->where('level', 'error')->get();
```

Perintah Artisan:

```bash
php artisan clickhouse:table-list
php artisan clickhouse:migration:install
php artisan clickhouse:migration:run
```

### ThinkPHP

Daftarkan service di `app/service.php`:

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

Setelah registrasi, container mengikat `clickhouse` ke instance `Manager`; bila aplikasi tidak memiliki `config/clickhouse.php`, konfigurasi default paket dipakai (membaca variabel lingkungan `CLICKHOUSE_*`), dan file tersebut dapat disalin ke `config/clickhouse.php` aplikasi untuk menimpanya. Terverifikasi pada ThinkPHP 8.1 dengan service discovery dan perintah `clickhouse:table-list`.

### Webman

Saat dipasang sebagai plugin Webman, konfigurasi disalin ke `config/plugin/erikwang2013/clickhouse-php/app.php` dan dimuat otomatis. Jika belum tersalin, salin `vendor/erikwang2013/clickhouse-php/src/Webman/config/clickhouse.php` secara manual ke sana atau gunakan variabel lingkungan `CLICKHOUSE_*`.

```php
use Erikwang2013\ClickHouse\Webman\ClickHouseService;

ClickHouseService::table('logs')->where('level', 'error')->get();
```

### Hyperf

Ditemukan otomatis melalui `ConfigProvider`, mendukung dependency injection dan connection pool korutin.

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

Cukup menambahkan satu baris bootstrap untuk integrasi tanpa konfigurasi (memakai variabel lingkungan `CLICKHOUSE_*`), berlaku baik untuk web maupun console:

```php
// config/web.php, config/console.php
'bootstrap' => ['Erikwang2013\ClickHouse\Yii2\Bootstrap'],
```

Anda juga bisa mendaftarkannya seperti biasa sebagai komponen aplikasi dan menentukan sendiri parameter koneksinya:

```php
// config/web.php
'components' => [
    'clickhouse' => [
        'class' => \Erikwang2013\ClickHouse\Yii2\ClickHouse::class,
        'config' => require __DIR__ . '/clickhouse.php',   // Array konfigurasi Manager, lihat Referensi Konfigurasi
    ],
],
```

```php
Yii::$app->clickhouse->table('logs')->where('level', 'error')->get();
ClickHouse::table('logs')->get();   // Facade statis: tetap bisa dipakai setelah komponen diinisialisasi
```

Kedua pintu masuk memakai Manager yang sama; jika `config` dikosongkan, variabel lingkungan `CLICKHOUSE_*` yang dibaca.

### Yii3

Paket ini sudah menyertakan `config/params.php` dan `config/di.php`; bila `yiisoft/config` terpasang, keduanya digabung secara otomatis sehingga tidak perlu registrasi.

```php
// Timpa parameter koneksi di config/params.php sisi aplikasi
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

Bila butuh multi-koneksi, connection pool, atau klien tingkat rendah, suntikkan `Erikwang2013\ClickHouse\Client\Manager` (juga sudah terdaftar).

## Referensi Query Builder

| Metode | Keterangan |
|------|------|
| `table($name)` / `from($name)` | Menentukan nama tabel |
| `select([...])` / `selectRaw($expr)` | Kolom SELECT. Nama kolom pada `select()` diberi tanda backtick (kata kunci cadangan seperti `` `order` `` bisa dipakai), alias `id as uid` masing-masing sisinya diberi backtick tersendiri; untuk menulis fungsi atau subquery gunakan `selectRaw()` atau `Expression` |
| `where($col, $op, $val)` | Kondisi (dengan 2 argumen `$op` default `=`). Bila nilainya `null` otomatis menjadi `IS NULL` / `IS NOT NULL` |
| `orWhere($col, $op, $val)` | Kondisi OR |
| `whereIn($col, $arr)` / `whereNotIn($col, $arr)` | IN / NOT IN |
| `whereBetween($col, [$min, $max])` | BETWEEN |
| `whereNull($col)` / `whereNotNull($col)` | IS NULL / IS NOT NULL |
| `whereRaw($sql)` | WHERE mentah (jangan lewatkan input pengguna) |
| `prewhere($col, $op, $val)` | PREWHERE, posisinya sebelum WHERE (pemangkasan pemindaian paling efektif di ClickHouse) |
| `orderBy($col, $dir)` | Pengurutan (default ASC) |
| `groupBy(...$cols)` | Pengelompokan |
| `having($col, $op, $val)` / `havingRaw($sql)` | HAVING, posisinya setelah GROUP BY. `having()` memperlakukan nama kolom sebagai identifier, jadi kondisi agregat (misalnya `count() > 100`) harus memakai `havingRaw()` atau `new Expression('count()')` |
| `limit($n)` / `offset($n)` | Paginasi |
| `final()` | Penggabungan dan deduplikasi saat membaca (ReplacingMergeTree dsb.) |
| `sample($ratio)` | Sampling `SAMPLE`, misalnya `sample(0.1)` |
| `settings([...])` | SETTINGS tingkat query, misalnya `settings(['max_execution_time' => 30])` |
| `count()` / `sum($col)` / `avg($col)` / `min($col)` / `max($col)` | Agregasi |
| `insert($data)` | Sisip (satu baris atau batch). Dalam satu batch semua baris harus punya kolom yang sama; kolom kurang atau berlebih langsung memicu error (mencegah nilai tertulis bergeser posisi) |
| `delete()` | Hapus (dikompilasi menjadi `ALTER TABLE ... DELETE`, **wajib memakai WHERE**, jika tidak akan melempar exception) |
| `get()` | Menjalankan query, mengembalikan Result |
| `first()` | Mengembalikan baris pertama |
| `toSql()` | Mengambil SQL yang dihasilkan |

### Hasil Besar dan Pembacaan Streaming

`get()` mengurai seluruh hasil menjadi array PHP, memorinya sekitar 7 kali ukuran respons (pengukuran pada tabel ramping 5 kolom: payload 93 B/baris → 677 B/baris setelah dekode, 100 ribu baris sekitar 73 MB). Untuk data berukuran besar gunakan `stream()` agar dikonsumsi baris demi baris; memorinya tidak bergantung pada ukuran hasil:

```php
use Erikwang2013\ClickHouse\Client\StreamingClientInterface;

$client = ClickHouse::client();           // Pakai ini saat butuh klien tingkat rendah (connection() mengembalikan builder)
if ($client instanceof StreamingClientInterface) {
    foreach ($client->stream('SELECT * FROM logs') as $row) {   // FORMAT JSONEachRow
        echo $row['message'], PHP_EOL;
    }
}

// Query dengan FORMAT sendiri (CSV/TSV dsb.) pakai raw(), body respons diambil apa adanya
$csv = $client->raw('SELECT * FROM logs FORMAT CSV');
```

Dalam mode pool `stream()` juga bisa dipakai: koneksi dikembalikan saat generator selesai dikonsumsi (atau dimusnahkan karena break lebih awal).

### Jalur SQL Mentah

Jalur berikut adalah kanal SQL mentah yang **disambung apa adanya**, jadi memasukkan input pengguna sama dengan menyerahkan database Anda: `selectRaw()`, `whereRaw()`, `havingRaw()`, `new Expression($sql)`, nilai `Blueprint::settings()`, serta string tipe kolom seperti `$table->string('col')` (`array($name, $type)`). Identifier dan nilai sendiri sudah di-escape (nama kolom memakai backtick, nilai di-escape sesuai tipe), tetapi potongan SQL mentah tidak diproses sama sekali.

`Expression` bisa diteruskan ke `select()` (dimasukkan ke dalam array), `where()`, `prewhere()`, `having()`, `orderBy()`, dan `groupBy()`, untuk ekspresi seperti `rand()` atau `toStartOfHour(ts)`.

## Tipe Kolom Schema

| Metode | Tipe ClickHouse |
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

## Referensi Konfigurasi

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

Tentang connection pool: konfigurasi `pool` hanya berlaku bila **tersedia kanal korutin** (Swoole / Swow / Workerman); di lingkungan sinkron seperti FPM konfigurasi ini diabaikan dan koneksi dibuat langsung, sehingga tidak ada batas konkurensi tambahan. Selain itu driver HTTP memakai Guzzle sinkron, jadi manfaat nyata dari pooling adalah "membatasi jumlah koneksi bersamaan + memakai ulang objek koneksi", **bukan otomatis menjadi non-blocking** — agar benar-benar non-blocking Anda perlu mengaktifkan sendiri hook curl milik Swoole (`Swoole\Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL)`, yang tidak termasuk dalam `SWOOLE_HOOK_ALL`) atau memakai CoroutineHandler dari hyperf/guzzle. `pool.driver` dapat dipakai untuk menentukan secara eksplisit: `swoole|swow|workerman|none`.

## Variabel Lingkungan

| Variabel | Nilai default | Keterangan |
|------|--------|------|
| `CLICKHOUSE_CONNECTION` | default | Nama koneksi default |
| `CLICKHOUSE_HOST` | localhost | Alamat host |
| `CLICKHOUSE_PORT` | 8123 | Port HTTP |
| `CLICKHOUSE_DB` | default | Nama database |
| `CLICKHOUSE_USER` | default | Nama pengguna |
| `CLICKHOUSE_PASS` | — | Kata sandi |
| `CLICKHOUSE_TIMEOUT` | 30 | Timeout koneksi (detik) |
| `CLICKHOUSE_HTTPS` | false | Apakah memakai HTTPS (password dikirim sebagai teks biasa jika false) |
| `CLICKHOUSE_DRIVER` | http | Jenis driver |
| `CLICKHOUSE_POOL_MIN` | 2 | Jumlah koneksi minimum |
| `CLICKHOUSE_POOL_MAX` | 16 | Jumlah koneksi maksimum |
| `CLICKHOUSE_POOL_TIMEOUT` | 5.0 | Timeout pengambilan koneksi (detik) |

Di PHP native variabel-variabel di atas dibaca oleh `ClickHouse::bootstrap()` / `Manager::fromEnv()`; berkas konfigurasi keenam framework membaca kumpulan nama variabel yang sama (termasuk `CLICKHOUSE_HTTPS`).

## Penanganan Exception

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
    // Masalah koneksi atau timeout
} catch (QueryException $e) {
    echo $e->getMessage();
    echo $e->getSql();      // SQL asli
} catch (ClickHouseException $e) {
    // Exception lainnya
}
```

## Dukungan

| WeChat | Alipay |
|------|--------|
| ![WeChat Pay](../../weixinpay.png) | ![Alipay](../../alipay.png) |

Terima kasih atas dukungan Anda!

## Lisensi

MIT License.  Copyright (c) 2026 erik [erik@erik.xyz](mailto:erik@erik.xyz) — https://erik.xyz
