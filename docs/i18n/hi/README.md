# clickhouse-php

PHP के लिए ClickHouse क्लाइंट। डिफ़ॉल्ट रूप से ClickHouse HTTP इंटरफ़ेस (पोर्ट 8123) से संवाद करता है; इसमें Query Builder, Schema Builder, माइग्रेशन सिस्टम और ORM अंतर्निहित हैं, और यह Laravel, ThinkPHP, Webman, Hyperf, Yii2, Yii3 के लिए अनुकूलित है।

लेयर अलगाव: `Manager → ClientInterface → PoolInterface → TransportInterface` — क्लाइंट का स्वरूप, कनेक्शन पूल और ट्रांसपोर्ट प्रोटोकॉल, तीनों इंटरफ़ेस-उन्मुख हैं और बदले जा सकते हैं।

[简体中文](../../../README.md) | [English](../../../README_EN.md) | [한국어](../ko/README.md) | [Русский](../ru/README.md) | [Deutsch](../de/README.md) | [Français](../fr/README.md) | [Español](../es/README.md) | [Português](../pt/README.md) | **हिन्दी** | [العربية](../ar/README.md) | [বাংলা](../bn/README.md) | [Bahasa Indonesia](../id/README.md) | [日本語](../ja/README.md)

![clickhouse-php प्रोजेक्ट का शुभंकर: बैंगनी स्कार्फ वाला कार्टून हैम्स्टर](../../pet.svg)

## प्रोजेक्ट संरचना

```
clickhouse-php/
├── src/
│   ├── ClickHouse.php                  # स्टैटिक फ़साड एंट्री
│   ├── Install.php                     # Webman प्लगिन इंस्टॉल/अनइंस्टॉल प्रवेश
│   ├── Client/                         # क्लाइंट लेयर: मल्टी-कनेक्शन, डायरेक्ट / पूल्ड दो रूप
│   │   ├── ClientInterface.php         # query / select / insert / ping
│   │   ├── Manager.php                 # मल्टी-कनेक्शन प्रबंधन, लेज़ी लोड + इंस्टेंस कैश
│   │   ├── HttpClient.php              # डायरेक्ट क्लाइंट, SQL निर्माण और रिस्पॉन्स पार्सिंग
│   │   └── PooledClient.php            # पूल्ड क्लाइंट, कनेक्शन अपने-आप लेता और लौटाता है
│   ├── Query/                          # क्वेरी बिल्डर
│   │   ├── Builder.php                 # चेन API और एग्रीगेशन एंट्री
│   │   ├── Grammar.php                 # SELECT / DELETE सिंटैक्स कंपाइल
│   │   ├── Expression.php              # रॉ एक्सप्रेशन
│   │   └── Result.php                  # रीड-ओनली रिज़ल्ट सेट
│   ├── Schema/                         # Schema Builder
│   │   ├── Builder.php                 # create / alter / drop / मेटाडेटा क्वेरी
│   │   ├── Blueprint.php               # कॉलम और इंजन पैरामीटर संग्रह
│   │   ├── Column.php                  # कॉलम परिभाषा
│   │   └── Grammar.php                 # DDL सिंटैक्स कंपाइल
│   ├── Migration/                      # माइग्रेशन सिस्टम
│   │   ├── Migration.php               # माइग्रेशन बेस क्लास
│   │   ├── Migrator.php                # run / rollback / refresh
│   │   └── Repository.php              # migrations टेबल रीड/राइट और mutation प्रतीक्षा
│   ├── ORM/                            # ORM
│   │   ├── Model.php                   # ActiveRecord बेस क्लास
│   │   └── Collection.php              # रीड-ओनली मॉडल कलेक्शन
│   ├── Pool/                           # कनेक्शन पूल
│   │   ├── PoolInterface.php           # get / put / stats / close
│   │   ├── AbstractPool.php            # साझा पूल लॉजिक (गिनती, टाइमआउट, रीफ़िल)
│   │   ├── SwoolePool.php              # Swoole कोरूटीन चैनल
│   │   ├── SwowPool.php                # Swow कोरूटीन चैनल
│   │   ├── WorkermanPool.php           # Workerman कोरूटीन चैनल
│   │   └── NoPool.php                  # FPM पारंपरिक मोड
│   ├── Transport/                      # ट्रांसपोर्ट लेयर
│   │   ├── TransportInterface.php      # send / close
│   │   └── HttpTransport.php           # Guzzle HTTP, पैरामीटर बाइंडिंग और FORMAT JSON
│   ├── Support/                        # Config / Quoter / Arr / Pet
│   ├── Exceptions/                     # Exception सिस्टम (1 बेस क्लास + 4 सब-क्लास)
│   ├── Laravel/                        # ServiceProvider · Facade · Artisan कमांड
│   ├── ThinkPHP/                       # Service · Facade · कमांड
│   ├── Webman/                         # Service · इंस्टॉल स्क्रिप्ट
│   ├── Hyperf/                         # ConfigProvider · कोरूटीन पूल · कमांड
│   ├── Yii2/                           # ऐप कंपोनेंट · Bootstrap से ऑटो-रजिस्ट्रेशन
│   └── Yii3/                           # सुविधाजनक एंट्री (रूट config/ से DI में रजिस्टर)
├── config/                             # Yii3 config-plugin: params.php / di.php
├── tests/                              # PHPUnit टेस्ट, डायरेक्टरी संरचना src जैसी
├── docs/                               # डिज़ाइन डायग्राम और दस्तावेज़
└── composer.json
```

## आर्किटेक्चर डिज़ाइन

![clickhouse-php आर्किटेक्चर डिज़ाइन: एंट्री लेयर, बिल्डर लेयर, क्लाइंट लेयर, कनेक्शन पूल लेयर, ट्रांसपोर्ट लेयर, सपोर्ट लेयर](architecture.svg)

ऊपर से नीचे छह लेयर हैं, हर लेयर केवल अपनी नीचे की लेयर की अमूर्त इंटरफ़ेस पर निर्भर है:

| लेयर | ज़िम्मेदारी | मुख्य टाइप |
|----|------|----------|
| एंट्री लेयर | फ़साड और फ्रेमवर्क अडैप्टेशन | `ClickHouse`, छह फ्रेमवर्क एडाप्टर |
| बिल्डर लेयर | क्वेरी और DDL बनाता है, कोई IO नहीं | `Query\Builder`, `Schema\Builder`, `ORM\Model`, `Migration\Migrator` |
| क्लाइंट लेयर | मल्टी-कनेक्शन प्रबंधन और निष्पादन एंट्री | `Manager`, `HttpClient`, `PooledClient` |
| कनेक्शन पूल लेयर | कनेक्शन रीयूज़ और समवर्ती सीमा | `PoolInterface`, `AbstractPool`, `NoPool` |
| ट्रांसपोर्ट लेयर | प्रोटोकॉल एनकोड/डिकोड और एरर मैपिंग | `HttpTransport` |
| सपोर्ट लेयर | कॉन्फ़िग, एस्केपिंग, Exception, लॉग | `Support\*`, `Exceptions\*`, PSR-3 `LoggerInterface` |

## फ़ीचर डिज़ाइन

![clickhouse-php फ़ीचर डिज़ाइन: Query Builder, Schema Builder, Migration सिस्टम, ORM, कनेक्शन पूल, फ्रेमवर्क इंटीग्रेशन](features.svg)

## लाइफ़साइकल

![clickhouse-php लाइफ़साइकल: क्वेरी के नौ चरण, एक्सेप्शन ब्रांच और माइग्रेशन लाइफ़साइकल](lifecycle.svg)

## इंस्टॉलेशन

```bash
composer require erikwang2013/clickhouse-php
```

- PHP >= 8.0 (8.0–8.6 पर सत्यापित; CI में PHP 8.6 शामिल है)
- एक्सटेंशन: `mbstring`
- निर्भरताएँ: `guzzlehttp/guzzle ^7.0 || ^8.0`, `psr/log ^3.0`

टेस्ट चलाएँ: `composer test` (या `vendor/bin/phpunit --no-coverage`), कुल 469 टेस्ट और 1025 एसेर्शन, PHP 8.5 और 8.6 पर सभी पास।

## क्विक स्टार्ट

### स्वतंत्र उपयोग (नेटिव PHP)

किसी फ्रेमवर्क की ज़रूरत नहीं। `CLICKHOUSE_*` एनवायरनमेंट वेरिएबल से इनिशियलाइज़ करें, बस एक लाइन काफ़ी है:

```php
use Erikwang2013\ClickHouse\ClickHouse;

ClickHouse::bootstrap();   // ClickHouse::setManager(Manager::fromEnv()) के बराबर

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

जो कॉन्फ़िग एनवायरनमेंट वेरिएबल से कवर नहीं होती (मल्टी-कनेक्शन, कनेक्शन पूल की ट्यूनिंग), उसे `Manager` में साफ़-साफ़ पास करें:

```php
use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;

// कॉन्फ़िग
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
            'https'    => false,         // true पर HTTPS
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
];

// इनिशियलाइज़
$manager = new Manager($config);
ClickHouse::setManager($manager);

// क्वेरी
$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}

// रॉ SQL
$result = ClickHouse::query('SELECT count(*) AS cnt FROM logs WHERE date = ?', ['2024-01-01']);
echo $result->first()['cnt'];

// एग्रीगेशन
$count = ClickHouse::table('logs')->where('level', 'error')->count();
$avgDuration = ClickHouse::table('logs')->avg('duration');
```

### डेटा इन्सर्ट करें

```php
// सिंगल रो
ClickHouse::table('logs')->insert([
    'date'      => '2024-01-01',
    'level'     => 'info',
    'message'   => 'hello',
    'duration'  => 12.5,
]);

// बल्क
ClickHouse::table('logs')->insert([
    ['date' => '2024-01-01', 'level' => 'info',  'message' => 'a', 'duration' => 1.2],
    ['date' => '2024-01-02', 'level' => 'error', 'message' => 'b', 'duration' => 3.4],
]);
```

### टेबल बनाना (Schema Builder)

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

// टेबल ड्रॉप करें
ClickHouse::schema()->drop('logs');

// टेबल अल्टर करें
ClickHouse::schema()->alter('logs', function ($table) {
    $table->nullable('source', 'String');
});
```

### डेटा माइग्रेशन

माइग्रेशन फ़ाइल बनाएँ (जैसे `2026_05_27_000000_create_logs_table.php`):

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

माइग्रेशन चलाएँ:

```php
use Erikwang2013\ClickHouse\Migration\Migrator;
use Erikwang2013\ClickHouse\Migration\Repository;

$client = ClickHouse::getManager()->connection();
$repository = new Repository($client);
$migrator = new Migrator($client, $repository, '/path/to/migrations');

$migrator->install();   // migrations टेबल बनाएँ
$migrator->run();       // बाक़ी माइग्रेशन चलाएँ
$migrator->rollback();  // पिछला बैच रोलबैक करें
$migrator->refresh();   // रोलबैक के बाद दोबारा चलाएँ
```

### ORM

```php
use Erikwang2013\ClickHouse\ORM\Model;

class Log extends Model
{
    protected string $table = 'logs';
    protected string $connection = 'default';
}

// क्वेरी
$logs = Log::where('level', 'error')
    ->orderBy('timestamp', 'desc')
    ->limit(50)
    ->get();

// एक रिकॉर्ड खोजें
$log = Log::find(123);

// एग्रीगेशन
$total = Log::where('date', '>=', '2024-01-01')->count();

// बल्क इन्सर्ट
Log::insert([
    ['date' => '2024-01-01', 'level' => 'info'],
    ['date' => '2024-01-02', 'level' => 'error'],
]);
```

### मल्टी-कनेक्शन

```php
$config = [
    'default' => 'default',
    'connections' => [
        'default' => ['driver' => 'http', 'host' => 'ch1.example.com', 'port' => 8123],
        'analytics' => ['driver' => 'http', 'host' => 'ch2.example.com', 'port' => 8123],
    ],
];

$manager = new Manager($config);

// निर्दिष्ट कनेक्शन उपयोग करें
ClickHouse::connection('analytics')->table('events')->get();
ClickHouse::table('events', 'analytics')->get();
```

## फ्रेमवर्क इंटीग्रेशन

### Laravel

कॉन्फ़िग फ़ाइल अपने-आप पब्लिश होती है, Composer ServiceProvider को ऑटो-डिस्कवर करता है।

```bash
php artisan vendor:publish --tag=clickhouse-config
```

```php
use Erikwang2013\ClickHouse\Laravel\Facades\ClickHouse;

ClickHouse::table('logs')->where('level', 'error')->get();
```

Artisan कमांड:

```bash
php artisan clickhouse:table-list
php artisan clickhouse:migration:install
php artisan clickhouse:migration:run
```

### ThinkPHP

`app/service.php` में सर्विस रजिस्टर करें:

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

रजिस्ट्रेशन के बाद कंटेनर `clickhouse` को `Manager` इंस्टेंस से बाइंड करता है; ऐप में `config/clickhouse.php` न होने पर पैकेज की डिफ़ॉल्ट कॉन्फ़िग (`CLICKHOUSE_*` एनवायरनमेंट वेरिएबल) उपयोग होती है, और ओवरराइड के लिए यह फ़ाइल ऐप के `config/clickhouse.php` में कॉपी करें। ThinkPHP 8.1 पर सर्विस डिस्कवरी और `clickhouse:table-list` कमांड से सत्यापित।

### Webman

Webman प्लगिन के रूप में इंस्टॉल करने पर कॉन्फ़िग `config/plugin/erikwang2013/clickhouse-php/app.php` पर कॉपी होकर अपने-आप लोड होता है। कॉपी न होने पर `vendor/erikwang2013/clickhouse-php/src/Webman/config/clickhouse.php` को मैन्युअली वहाँ कॉपी करें या `CLICKHOUSE_*` एनवायरनमेंट वेरिएबल्स का उपयोग करें।

```php
use Erikwang2013\ClickHouse\Webman\ClickHouseService;

ClickHouseService::table('logs')->where('level', 'error')->get();
```

### Hyperf

`ConfigProvider` से ऑटो-डिस्कवरी, डिपेंडेंसी इंजेक्शन और कोरूटीन कनेक्शन पूल समर्थित।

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

bootstrap की एक लाइन जोड़ते ही बिना कॉन्फ़िग के जुड़ जाता है (`CLICKHOUSE_*` एनवायरनमेंट वेरिएबल से), वेब और कंसोल दोनों में काम करता है:

```php
// config/web.php, config/console.php
'bootstrap' => ['Erikwang2013\ClickHouse\Yii2\Bootstrap'],
```

चाहें तो सामान्य तरीक़े से ऐप्लिकेशन कंपोनेंट के रूप में भी रजिस्टर कर सकते हैं, अपने कनेक्शन पैरामीटर के साथ:

```php
// config/web.php
'components' => [
    'clickhouse' => [
        'class' => \Erikwang2013\ClickHouse\Yii2\ClickHouse::class,
        'config' => require __DIR__ . '/clickhouse.php',   // Manager कॉन्फ़िग ऐरे, देखें "कॉन्फ़िग संदर्भ"
    ],
],
```

```php
Yii::$app->clickhouse->table('logs')->where('level', 'error')->get();
ClickHouse::table('logs')->get();   // स्टैटिक फ़साड: कंपोनेंट इनिशियलाइज़ होने पर यह भी उपलब्ध
```

दोनों एंट्री एक ही Manager साझा करती हैं; `config` ख़ाली छोड़ें तो `CLICKHOUSE_*` एनवायरनमेंट वेरिएबल पढ़े जाते हैं।

### Yii3

पैकेज के साथ `config/params.php` और `config/di.php` आते हैं; `yiisoft/config` इंस्टॉल हो तो वे अपने-आप मर्ज हो जाते हैं, रजिस्टर करने की ज़रूरत नहीं।

```php
// ऐप की config/params.php में कनेक्शन पैरामीटर ओवरराइड करें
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

मल्टी-कनेक्शन, कनेक्शन पूल या अंदरूनी क्लाइंट चाहिए तो `Erikwang2013\ClickHouse\Client\Manager` इंजेक्ट करें (यह भी रजिस्टर है)।

## Query Builder संदर्भ

| मेथड | विवरण |
|------|------|
| `table($name)` / `from($name)` | टेबल नाम निर्दिष्ट करें |
| `select([...])` / `selectRaw($expr)` | SELECT कॉलम। `select()` के कॉलम नाम बैकटिक में आते हैं (`` `order` `` जैसे रिज़र्व्ड शब्द चल जाते हैं), और एलियस `id as uid` के दोनों ओर अलग-अलग बैकटिक लगते हैं; फ़ंक्शन या सब-क्वेरी लिखनी हो तो `selectRaw()` या `Expression` इस्तेमाल करें |
| `where($col, $op, $val)` | शर्त (2 पैरामीटर होने पर `$op` डिफ़ॉल्ट `=`)। मान `null` हो तो अपने-आप `IS NULL` / `IS NOT NULL` बन जाता है |
| `orWhere($col, $op, $val)` | OR शर्त |
| `whereIn($col, $arr)` / `whereNotIn($col, $arr)` | IN / NOT IN |
| `whereBetween($col, [$min, $max])` | BETWEEN |
| `whereNull($col)` / `whereNotNull($col)` | IS NULL / IS NOT NULL |
| `whereRaw($sql)` | रॉ WHERE (यूज़र इनपुट न भेजें) |
| `prewhere($col, $op, $val)` | PREWHERE, WHERE से पहले (ClickHouse की सबसे कारगर स्कैन छँटाई) |
| `orderBy($col, $dir)` | सॉर्ट (डिफ़ॉल्ट ASC) |
| `groupBy(...$cols)` | ग्रुपिंग |
| `having($col, $op, $val)` / `havingRaw($sql)` | HAVING, GROUP BY के बाद। `having()` कॉलम नाम को आइडेंटिफ़ायर मानकर बैकटिक लगाता है, इसलिए एग्रीगेट शर्त (जैसे `count() > 100`) के लिए `havingRaw()` या `new Expression('count()')` इस्तेमाल करें |
| `limit($n)` / `offset($n)` | पेजिंग |
| `final()` | पढ़ते समय डिडुप्लिकेट मर्ज (ReplacingMergeTree आदि) |
| `sample($ratio)` | SAMPLE सैंपलिंग, जैसे `sample(0.1)` |
| `settings([...])` | क्वेरी-स्तर के SETTINGS, जैसे `settings(['max_execution_time' => 30])` |
| `count()` / `sum($col)` / `avg($col)` / `min($col)` / `max($col)` | एग्रीगेशन |
| `insert($data)` | इन्सर्ट (सिंगल रो या बल्क)। एक ही बैच की सभी रो में कॉलम एक जैसे होने चाहिए — कॉलम कम या ज़्यादा होने पर सीधे एरर, ताकि मान गलत जगह न लिखे जाएँ |
| `delete()` | डिलीट (`ALTER TABLE ... DELETE` में कंपाइल होता है, **WHERE ज़रूरी है**, वरना Exception) |
| `get()` | क्वेरी चलाएँ, Result लौटाएँ |
| `first()` | पहला रिकॉर्ड लौटाएँ |
| `toSql()` | जनरेट किया गया SQL पाएँ |

### बड़े रिज़ल्ट सेट और स्ट्रीमिंग रीडिंग

`get()` पूरे रिज़ल्ट सेट को PHP ऐरे में पार्स करता है, जिससे मेमोरी रिस्पॉन्स के साइज़ की लगभग 7 गुना हो जाती है (5 कॉलम की पतली टेबल पर मापा गया: पेलोड 93 B/रो → डिकोड के बाद 677 B/रो, 1 लाख रो पर लगभग 73 MB)। डेटा बड़ा हो तो `stream()` से एक-एक रो पढ़ें — मेमोरी रिज़ल्ट सेट के साइज़ पर निर्भर नहीं रहेगी:

```php
use Erikwang2013\ClickHouse\Client\StreamingClientInterface;

$client = ClickHouse::client();           // अंदरूनी क्लाइंट चाहिए तो यही (connection() बिल्डर लौटाता है)
if ($client instanceof StreamingClientInterface) {
    foreach ($client->stream('SELECT * FROM logs') as $row) {   // FORMAT JSONEachRow
        echo $row['message'], PHP_EOL;
    }
}

// जिन क्वेरी में FORMAT पहले से है (CSV/TSV आदि) उनके लिए raw(); रिस्पॉन्स बॉडी ज्यों-की-त्यों मिलती है
$csv = $client->raw('SELECT * FROM logs FORMAT CSV');
```

पूल्ड मोड में भी `stream()` वैसे ही चलता है: जनरेटर पूरा खप जाने पर (या जल्दी break करने पर नष्ट होने पर) कनेक्शन वापस लौट जाता है।

### रॉ SQL एंट्री

ये एंट्री **ज्यों-की-त्यों जोड़े जाने वाले** रॉ SQL चैनल हैं — इनमें यूज़र इनपुट भेजना यानी डेटाबेस सौंप देना: `selectRaw()`, `whereRaw()`, `havingRaw()`, `new Expression($sql)`, `Blueprint::settings()` के मान, और `$table->string('col')` जैसी कॉलम-टाइप स्ट्रिंग (`array($name, $type)`)। आइडेंटिफ़ायर और मान ख़ुद एस्केप हो जाते हैं (कॉलम नाम बैकटिक में, मान टाइप के हिसाब से), लेकिन रॉ SQL फ़्रैगमेंट पर कोई प्रोसेसिंग नहीं होती।

`Expression` को `select()` (ऐरे के अंदर), `where()`, `prewhere()`, `having()`, `orderBy()`, `groupBy()` में पास किया जा सकता है — `rand()`, `toStartOfHour(ts)` जैसे एक्सप्रेशन के लिए।

## Schema कॉलम टाइप

| मेथड | ClickHouse टाइप |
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

## कॉन्फ़िग संदर्भ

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

कनेक्शन पूल के बारे में: `pool` कॉन्फ़िग तभी असर करती है जब **कोरूटीन चैनल उपलब्ध हों** (Swoole / Swow / Workerman); FPM जैसे सिंक्रोनस माहौल में यह नज़रअंदाज़ होती है और सीधे कनेक्ट होता है — कोई समवर्ती सीमा नहीं मिलती। साथ ही HTTP ड्राइवर सिंक्रोनस Guzzle इस्तेमाल करता है, इसलिए पूलिंग का असली फ़ायदा "समवर्ती कनेक्शन की सीमा + कनेक्शन ऑब्जेक्ट का रीयूज़" है — **यह अपने-आप नॉन-ब्लॉकिंग नहीं हो जाता**। सचमुच नॉन-ब्लॉकिंग चाहिए तो Swoole का curl हुक ख़ुद चालू करें (`Swoole\Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL)`, जो `SWOOLE_HOOK_ALL` में नहीं आता) या hyperf/guzzle का CoroutineHandler लगाएँ। `pool.driver` से `swoole|swow|workerman|none` साफ़-साफ़ तय कर सकते हैं।

## एनवायरनमेंट वेरिएबल

| वेरिएबल | डिफ़ॉल्ट | विवरण |
|------|--------|------|
| `CLICKHOUSE_CONNECTION` | default | डिफ़ॉल्ट कनेक्शन नाम |
| `CLICKHOUSE_HOST` | localhost | होस्ट पता |
| `CLICKHOUSE_PORT` | 8123 | HTTP पोर्ट |
| `CLICKHOUSE_DB` | default | डेटाबेस नाम |
| `CLICKHOUSE_USER` | default | यूज़रनेम |
| `CLICKHOUSE_PASS` | — | पासवर्ड |
| `CLICKHOUSE_TIMEOUT` | 30 | कनेक्शन टाइमआउट (सेकंड) |
| `CLICKHOUSE_HTTPS` | false | HTTPS इस्तेमाल करें या नहीं (false पर पासवर्ड सादे टेक्स्ट में जाता है) |
| `CLICKHOUSE_DRIVER` | http | ड्राइवर टाइप |
| `CLICKHOUSE_POOL_MIN` | 2 | न्यूनतम कनेक्शन |
| `CLICKHOUSE_POOL_MAX` | 16 | अधिकतम कनेक्शन |
| `CLICKHOUSE_POOL_TIMEOUT` | 5.0 | कनेक्शन लेने का टाइमआउट (सेकंड) |

ऊपर दिए गए वेरिएबल नेटिव PHP में `ClickHouse::bootstrap()` / `Manager::fromEnv()` पढ़ते हैं, और छहों फ्रेमवर्क की कॉन्फ़िग फ़ाइलें भी यही वेरिएबल नाम पढ़ती हैं (`CLICKHOUSE_HTTPS` सहित)।

## Exception हैंडलिंग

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
    // कनेक्शन या टाइमआउट की समस्या
} catch (QueryException $e) {
    echo $e->getMessage();
    echo $e->getSql();      // रॉ SQL
} catch (ClickHouseException $e) {
    // अन्य Exception
}
```

## सहयोग करें

| WeChat Pay | Alipay |
|------|--------|
| ![WeChat Pay](../../weixinpay.png) | ![Alipay](../../alipay.png) |

आपके सहयोग के लिए धन्यवाद!

## लाइसेंस

MIT License.  Copyright (c) 2026 erik [erik@erik.xyz](mailto:erik@erik.xyz) — https://erik.xyz
