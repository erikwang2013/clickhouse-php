# clickhouse-php

PHP 製 ClickHouse クライアント。デフォルトでは ClickHouse HTTP インターフェース（ポート 8123）を介して通信し、クエリビルダー、Schema Builder、マイグレーションシステム、ORM を内蔵し、Laravel、ThinkPHP、Webman、Hyperf、Yii2、Yii3 に対応しています。

階層は疎結合：`Manager → ClientInterface → PoolInterface → TransportInterface`。クライアント形態、コネクションプール、トランスポートプロトコルはそれぞれインターフェース指向で、いずれも差し替え可能です。

[简体中文](../../../README.md) | [English](../../../README_EN.md) | [한국어](../ko/README.md) | [Русский](../ru/README.md) | [Deutsch](../de/README.md) | [Français](../fr/README.md) | [Español](../es/README.md) | [Português](../pt/README.md) | [हिन्दी](../hi/README.md) | [العربية](../ar/README.md) | [বাংলা](../bn/README.md) | [Bahasa Indonesia](../id/README.md) | **日本語**

![clickhouse-php のマスコット：紫のスカーフをしたカートゥーン風ハムスター](../../pet.svg)

## プロジェクト構成

```
clickhouse-php/
├── src/
│   ├── ClickHouse.php                  # 静的ファサードの入口
│   ├── Install.php                     # Webman プラグインのインストール / アンインストール入口
│   ├── Client/                         # クライアント層：マルチ接続、直結 / プールの 2 形態
│   │   ├── ClientInterface.php         # query / select / insert / ping
│   │   ├── Manager.php                 # マルチ接続管理、遅延ロード + インスタンスキャッシュ
│   │   ├── HttpClient.php              # 直結クライアント、SQL の組み立てと応答解析を担当
│   │   └── PooledClient.php            # プールクライアント、接続の取得と返却を自動化
│   ├── Query/                          # クエリビルダー
│   │   ├── Builder.php                 # チェーン API と集計の入口
│   │   ├── Grammar.php                 # SELECT / DELETE 構文のコンパイル
│   │   ├── Expression.php              # 生の式
│   │   └── Result.php                  # 読み取り専用の結果セット
│   ├── Schema/                         # Schema Builder
│   │   ├── Builder.php                 # create / alter / drop / メタ情報クエリ
│   │   ├── Blueprint.php               # カラムとエンジンパラメータの収集
│   │   ├── Column.php                  # カラム定義
│   │   └── Grammar.php                 # DDL 構文のコンパイル
│   ├── Migration/                      # マイグレーションシステム
│   │   ├── Migration.php               # マイグレーション基底クラス
│   │   ├── Migrator.php                # run / rollback / refresh
│   │   └── Repository.php              # 記録テーブルの読み書きと mutation 待機
│   ├── ORM/                            # ORM
│   │   ├── Model.php                   # ActiveRecord 基底クラス
│   │   └── Collection.php              # 読み取り専用のモデルコレクション
│   ├── Pool/                           # コネクションプール
│   │   ├── PoolInterface.php           # get / put / stats / close
│   │   ├── AbstractPool.php            # 共通プールロジック（カウント、タイムアウト、補充）
│   │   ├── SwoolePool.php              # Swoole コルーチンチャネル
│   │   ├── SwowPool.php                # Swow コルーチンチャネル
│   │   ├── WorkermanPool.php           # Workerman コルーチンチャネル
│   │   └── NoPool.php                  # FPM 従来モード
│   ├── Transport/                      # トランスポート層
│   │   ├── TransportInterface.php      # send / close
│   │   └── HttpTransport.php           # Guzzle HTTP、パラメータバインドと FORMAT JSON
│   ├── Support/                        # Config / Quoter / Arr / Pet
│   ├── Exceptions/                     # 例外体系（基底 1 つ + サブ 4 つ）
│   ├── Laravel/                        # ServiceProvider · Facade · Artisan コマンド
│   ├── ThinkPHP/                       # Service · Facade · コマンド
│   ├── Webman/                         # Service · インストールスクリプト
│   ├── Hyperf/                         # ConfigProvider · コルーチンコネクションプール · コマンド
│   ├── Yii2/                           # アプリケーションコンポーネント · Bootstrap 自動登録
│   └── Yii3/                           # 手軽な入口（ルートの config/ から DI に登録）
├── config/                             # Yii3 config-plugin：params.php / di.php
├── tests/                              # PHPUnit テスト、ディレクトリは src と同構造
├── docs/                               # 設計図とドキュメント
└── composer.json
```

## アーキテクチャ設計

![clickhouse-php アーキテクチャ設計：入口層、構築層、クライアント層、コネクションプール層、トランスポート層、サポート層](architecture.svg)

上から下へ六つの層に分かれ、各層はその直下の層の抽象インターフェースのみに依存します：

| 層 | 役割 | 主要な型 |
|----|------|----------|
| 入口層 | ファサードとフレームワーク適応 | `ClickHouse`、6 つのフレームワークアダプタ |
| 構築層 | クエリと DDL の組み立て、IO は発生しない | `Query\Builder`、`Schema\Builder`、`ORM\Model`、`Migration\Migrator` |
| クライアント層 | マルチ接続管理と実行の入口 | `Manager`、`HttpClient`、`PooledClient` |
| プール層 | 接続の再利用と同時実行の上限 | `PoolInterface`、`AbstractPool`、`NoPool` |
| トランスポート層 | プロトコルの符号化とエラー変換 | `HttpTransport` |
| サポート層 | 設定、エスケープ、例外、ログ | `Support\*`、`Exceptions\*`、PSR-3 `LoggerInterface` |

## 機能設計

![clickhouse-php 機能設計：クエリビルダー、Schema Builder、マイグレーションシステム、ORM、コネクションプール、フレームワーク統合](features.svg)

## ライフサイクル

![clickhouse-php ライフサイクル：クエリの 9 ステップ経路、例外分岐、マイグレーションのライフサイクル](lifecycle.svg)

## インストール

```bash
composer require erikwang2013/clickhouse-php
```

- PHP >= 8.0（8.0–8.6 で検証済み、CI は PHP 8.6 まで対応）
- 拡張: `mbstring`
- 依存: `guzzlehttp/guzzle ^7.0 || ^8.0`、`psr/log ^3.0`

テスト実行: `composer test`（または `vendor/bin/phpunit --no-coverage`）。469 テスト・1025 アサーション、PHP 8.5 と 8.6 で全件成功。

## クイックスタート

### スタンドアロン利用（ネイティブ PHP）

フレームワークに依存しません。`CLICKHOUSE_*` 環境変数で初期化でき、たった 1 行で済みます：

```php
use Erikwang2013\ClickHouse\ClickHouse;

ClickHouse::bootstrap();   // ClickHouse::setManager(Manager::fromEnv()) と等価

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

環境変数ではカバーできない設定（マルチ接続、コネクションプールのチューニング）は `Manager` に明示的に渡します：

```php
use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;

// 設定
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
            'https'    => false,         // true で HTTPS
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
];

// 初期化
$manager = new Manager($config);
ClickHouse::setManager($manager);

// クエリ
$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}

// 生の SQL
$result = ClickHouse::query('SELECT count(*) AS cnt FROM logs WHERE date = ?', ['2024-01-01']);
echo $result->first()['cnt'];

// 集計
$count = ClickHouse::table('logs')->where('level', 'error')->count();
$avgDuration = ClickHouse::table('logs')->avg('duration');
```

### データの挿入

```php
// 単行
ClickHouse::table('logs')->insert([
    'date'      => '2024-01-01',
    'level'     => 'info',
    'message'   => 'hello',
    'duration'  => 12.5,
]);

// 一括
ClickHouse::table('logs')->insert([
    ['date' => '2024-01-01', 'level' => 'info',  'message' => 'a', 'duration' => 1.2],
    ['date' => '2024-01-02', 'level' => 'error', 'message' => 'b', 'duration' => 3.4],
]);
```

### テーブル作成 (Schema Builder)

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

// テーブル削除
ClickHouse::schema()->drop('logs');

// テーブル変更
ClickHouse::schema()->alter('logs', function ($table) {
    $table->nullable('source', 'String');
});
```

### データマイグレーション

マイグレーションファイルを作成します（例：`2026_05_27_000000_create_logs_table.php`）：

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

マイグレーションの実行：

```php
use Erikwang2013\ClickHouse\Migration\Migrator;
use Erikwang2013\ClickHouse\Migration\Repository;

$client = ClickHouse::getManager()->connection();
$repository = new Repository($client);
$migrator = new Migrator($client, $repository, '/path/to/migrations');

$migrator->install();   // マイグレーション記録表を作成
$migrator->run();       // 未実行のマイグレーションを実行
$migrator->rollback();  // 直前のバッチをロールバック
$migrator->refresh();   // ロールバック後に再実行
```

### ORM

```php
use Erikwang2013\ClickHouse\ORM\Model;

class Log extends Model
{
    protected string $table = 'logs';
    protected string $connection = 'default';
}

// クエリ
$logs = Log::where('level', 'error')
    ->orderBy('timestamp', 'desc')
    ->limit(50)
    ->get();

// 1 件取得
$log = Log::find(123);

// 集計
$total = Log::where('date', '>=', '2024-01-01')->count();

// 一括挿入
Log::insert([
    ['date' => '2024-01-01', 'level' => 'info'],
    ['date' => '2024-01-02', 'level' => 'error'],
]);
```

### マルチ接続

```php
$config = [
    'default' => 'default',
    'connections' => [
        'default' => ['driver' => 'http', 'host' => 'ch1.example.com', 'port' => 8123],
        'analytics' => ['driver' => 'http', 'host' => 'ch2.example.com', 'port' => 8123],
    ],
];

$manager = new Manager($config);

// 指定した接続を使用
ClickHouse::connection('analytics')->table('events')->get();
ClickHouse::table('events', 'analytics')->get();
```

## フレームワーク統合

### Laravel

設定ファイルは自動公開され、Composer が ServiceProvider を自動検出します。

```bash
php artisan vendor:publish --tag=clickhouse-config
```

```php
use Erikwang2013\ClickHouse\Laravel\Facades\ClickHouse;

ClickHouse::table('logs')->where('level', 'error')->get();
```

Artisan コマンド：

```bash
php artisan clickhouse:table-list
php artisan clickhouse:migration:install
php artisan clickhouse:migration:run
```

### ThinkPHP

`app/service.php` にサービスを登録します：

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

サービス登録後、コンテナは `clickhouse` を `Manager` インスタンスにバインドします。アプリに `config/clickhouse.php` が無い場合はパッケージのデフォルト設定（`CLICKHOUSE_*` 環境変数を読み取り）を使い、アプリの `config/clickhouse.php` にコピーして上書きできます。ThinkPHP 8.1 でサービスディスカバリと `clickhouse:table-list` コマンドを検証済みです。

### Webman

Webman プラグインとしてインストールすると、設定は `config/plugin/erikwang2013/clickhouse-php/app.php` にコピーされて自動でロードされます。コピーされていない場合は `vendor/erikwang2013/clickhouse-php/src/Webman/config/clickhouse.php` を手動でそのパスへコピーするか、`CLICKHOUSE_*` 環境変数を使用してください。

```php
use Erikwang2013\ClickHouse\Webman\ClickHouseService;

ClickHouseService::table('logs')->where('level', 'error')->get();
```

### Hyperf

`ConfigProvider` による自動検出に対応し、依存性注入とコルーチンコネクションプールを利用できます。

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

bootstrap に 1 行追加するだけで設定なしで導入でき（`CLICKHOUSE_*` 環境変数を使用）、web と console の両方で有効です。

```php
// config/web.php、config/console.php
'bootstrap' => ['Erikwang2013\ClickHouse\Yii2\Bootstrap'],
```

通常どおりアプリケーションコンポーネントとして登録し、接続パラメータを自分で指定することもできます。

```php
// config/web.php
'components' => [
    'clickhouse' => [
        'class' => \Erikwang2013\ClickHouse\Yii2\ClickHouse::class,
        'config' => require __DIR__ . '/clickhouse.php',   // Manager の設定配列（設定リファレンス参照）
    ],
],
```

```php
Yii::$app->clickhouse->table('logs')->where('level', 'error')->get();
ClickHouse::table('logs')->get();   // 静的ファサード：コンポーネント初期化後も同様に利用可能
```

2 つの入口は同じ Manager を共有します。`config` を空にすると `CLICKHOUSE_*` 環境変数を読み取ります。

### Yii3

パッケージに `config/params.php` と `config/di.php` が同梱されており、`yiisoft/config` を導入していれば自動的にマージされるため、登録は不要です。

```php
// アプリ側の config/params.php で接続パラメータを上書き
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

マルチ接続、コネクションプール、低レベルクライアントが必要な場合は、`Erikwang2013\ClickHouse\Client\Manager` を注入します（こちらも登録済み）。

## クエリビルダーリファレンス

| メソッド | 説明 |
|------|------|
| `table($name)` / `from($name)` | テーブル名を指定 |
| `select([...])` / `selectRaw($expr)` | SELECT のカラム。`select()` のカラム名はバッククォートで引用されます（`` `order` `` のような予約語も使えます）。別名 `id as uid` は両側をそれぞれ引用。関数やサブクエリを書くときは `selectRaw()` か `Expression` を使ってください |
| `where($col, $op, $val)` | 条件（2 引数のとき `$op` は既定で `=`）。値が `null` のときは自動で `IS NULL` / `IS NOT NULL` に変換されます |
| `orWhere($col, $op, $val)` | OR 条件 |
| `whereIn($col, $arr)` / `whereNotIn($col, $arr)` | IN / NOT IN |
| `whereBetween($col, [$min, $max])` | BETWEEN |
| `whereNull($col)` / `whereNotNull($col)` | IS NULL / IS NOT NULL |
| `whereRaw($sql)` | 生の WHERE（ユーザー入力を渡さないこと） |
| `prewhere($col, $op, $val)` | PREWHERE。位置は WHERE の前です（ClickHouse で最も効果的なスキャン絞り込み） |
| `orderBy($col, $dir)` | 並べ替え（既定は ASC） |
| `groupBy(...$cols)` | グループ化 |
| `having($col, $op, $val)` / `havingRaw($sql)` | HAVING。位置は GROUP BY の後です。`having()` はカラム名を識別子として引用するため、集計条件（`count() > 100` など）は `havingRaw()` か `new Expression('count()')` を使ってください |
| `limit($n)` / `offset($n)` | ページング |
| `final()` | 読み取り時に重複排除してマージ（ReplacingMergeTree など） |
| `sample($ratio)` | SAMPLE サンプリング（例：`sample(0.1)`） |
| `settings([...])` | クエリ単位の SETTINGS（例：`settings(['max_execution_time' => 30])`） |
| `count()` / `sum($col)` / `avg($col)` / `min($col)` / `max($col)` | 集計 |
| `insert($data)` | 挿入（単行または一括）。同じバッチ内では各行のカラムが揃っている必要があり、カラムの不足や過多はそのままエラーになります（値が位置ずれで書き込まれるのを防ぐため） |
| `delete()` | 削除（`ALTER TABLE ... DELETE` にコンパイルされます。**WHERE が必須**で、なければ例外を投げます） |
| `get()` | クエリを実行し Result を返す |
| `first()` | 先頭の 1 件を返す |
| `toSql()` | 生成された SQL を取得 |

### 大きな結果セットとストリーミング読み取り

`get()` は結果セット全体を PHP の配列に展開するため、メモリ消費は応答サイズの約 7 倍になります（5 カラムの細いテーブルでの実測：ペイロード 93 B/行 → デコード後 677 B/行、10 万行で約 73 MB）。データ量が多いときは `stream()` で 1 行ずつ消費してください。メモリ使用量は結果セットの大きさに依存しません：

```php
use Erikwang2013\ClickHouse\Client\StreamingClientInterface;

$client = ClickHouse::client();           // 低レベルクライアントが必要なときはこれを使う（connection() が返すのはビルダー）
if ($client instanceof StreamingClientInterface) {
    foreach ($client->stream('SELECT * FROM logs') as $row) {   // FORMAT JSONEachRow
        echo $row['message'], PHP_EOL;
    }
}

// FORMAT を自前で指定するクエリ（CSV/TSV など）は raw() を使い、応答ボディをそのまま受け取る
$csv = $client->raw('SELECT * FROM logs FORMAT CSV');
```

プールモードでも `stream()` は同様に使えます。接続はジェネレータの消費が完了したとき（または途中で break して破棄されたとき）に返却されます。

### 生の SQL 入口

以下の入口は**そのまま連結される**生の SQL チャネルであり、ユーザー入力を渡すことはデータベースを明け渡すのと同じです：`selectRaw()`、`whereRaw()`、`havingRaw()`、`new Expression($sql)`、`Blueprint::settings()` の値、そして `$table->string('col')` のようなカラム型の文字列（`array($name, $type)`）。識別子と値そのものはエスケープ済みです（カラム名はバッククォート、値は型に応じてエスケープ）が、生の SQL 断片は一切処理されません。

`Expression` は `select()`（配列に入れて渡します）、`where()`、`prewhere()`、`having()`、`orderBy()`、`groupBy()` に渡すことができ、`rand()` や `toStartOfHour(ts)` のような式に使います。

## Schema のカラム型

| メソッド | ClickHouse の型 |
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

## 設定リファレンス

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

コネクションプールについて：`pool` 設定は**利用可能なコルーチンチャネルが存在する場合**にのみ有効です（Swoole / Swow / Workerman）。FPM などの同期環境では無視されて直結となり、同時実行数の上限はかかりません。また HTTP ドライバは同期 Guzzle を使うため、プール化の実際の利点は「同時接続数の制限 + 接続オブジェクトの再利用」であり、**自動的にノンブロッキングになるわけではありません** —— 本当にノンブロッキングにするには Swoole の curl フック（`Swoole\Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL)`、これは `SWOOLE_HOOK_ALL` には含まれません）を自分で有効にするか、hyperf/guzzle の CoroutineHandler を導入する必要があります。`pool.driver` で `swoole|swow|workerman|none` を明示的に指定できます。

## 環境変数

| 変数 | 既定値 | 説明 |
|------|--------|------|
| `CLICKHOUSE_CONNECTION` | default | 既定の接続名 |
| `CLICKHOUSE_HOST` | localhost | ホストアドレス |
| `CLICKHOUSE_PORT` | 8123 | HTTP ポート |
| `CLICKHOUSE_DB` | default | データベース名 |
| `CLICKHOUSE_USER` | default | ユーザー名 |
| `CLICKHOUSE_PASS` | — | パスワード |
| `CLICKHOUSE_TIMEOUT` | 30 | 接続タイムアウト（秒） |
| `CLICKHOUSE_HTTPS` | false | HTTPS を使うか（false のときパスワードは平文送信） |
| `CLICKHOUSE_DRIVER` | http | ドライバ種別 |
| `CLICKHOUSE_POOL_MIN` | 2 | 最小接続数 |
| `CLICKHOUSE_POOL_MAX` | 16 | 最大接続数 |
| `CLICKHOUSE_POOL_TIMEOUT` | 5.0 | 接続取得タイムアウト（秒） |

以上の変数はネイティブ PHP では `ClickHouse::bootstrap()` / `Manager::fromEnv()` が読み取ります。6 つのフレームワークの設定ファイルも同じ変数名のセット（`CLICKHOUSE_HTTPS` を含む）を読み取ります。

## 例外処理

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
    // 接続またはタイムアウトの問題
} catch (QueryException $e) {
    echo $e->getMessage();
    echo $e->getSql();      // 生の SQL
} catch (ClickHouseException $e) {
    // その他の例外
}
```

## ご支援のお願い

| WeChat | Alipay |
|------|--------|
| ![WeChat Pay](../../weixinpay.png) | ![Alipay](../../alipay.png) |

ご支援ありがとうございます！

## ライセンス

MIT License.  Copyright (c) 2026 erik [erik@erik.xyz](mailto:erik@erik.xyz) — https://erik.xyz
