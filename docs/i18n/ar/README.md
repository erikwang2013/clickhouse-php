# clickhouse-php

عميل ClickHouse لـ PHP. يتواصل افتراضيًا عبر واجهة ClickHouse HTTP (المنفذ 8123)، ويتضمن منشئ استعلامات وSchema Builder ونظام مهاجرات وORM، مع دعم Laravel وThinkPHP وWebman وHyperf وYii2 وYii3.

فصل طَبَقي: `Manager → ClientInterface → PoolInterface → TransportInterface`، إذ يستند شكل العميل وحوض الاتصالات وبروتوكول النقل كلٌّ إلى واجهته الخاصة، ويمكن استبدالها جميعًا.

[简体中文](../../../README.md) | [English](../../../README_EN.md) | [한국어](../ko/README.md) | [Русский](../ru/README.md) | [Deutsch](../de/README.md) | [Français](../fr/README.md) | [Español](../es/README.md) | [Português](../pt/README.md) | [हिन्दी](../hi/README.md) | **العربية** | [বাংলা](../bn/README.md) | [Bahasa Indonesia](../id/README.md) | [日本語](../ja/README.md)

![حيوان مشروع clickhouse-php الأليف: هامستر كرتوني يرتدي وشاحًا بنفسجيًا](../../pet.svg)

## هيكل المشروع

```
clickhouse-php/
├── src/
│   ├── ClickHouse.php                  # مدخل الواجهة الساكنة
│   ├── Install.php                     # مدخل تثبيت/إلغاء إضافة Webman
│   ├── Client/                         # طبقة العميل: اتصالات متعددة، مباشر / من الحوض
│   │   ├── ClientInterface.php         # query / select / insert / ping
│   │   ├── Manager.php                 # إدارة اتصالات متعددة، تحميل كسول + تخزين النسخ
│   │   ├── HttpClient.php              # عميل مباشر، مسؤول عن تجميع SQL وتحليل الاستجابة
│   │   └── PooledClient.php            # عميل من الحوض، يأخذ الاتصال ويعيده تلقائيًا
│   ├── Query/                          # منشئ الاستعلامات
│   │   ├── Builder.php                 # واجهة تسلسلية ومدخل التجميع
│   │   ├── Grammar.php                 # ترجمة صيغة SELECT / DELETE
│   │   ├── Expression.php              # تعبير خام
│   │   └── Result.php                  # مجموعة نتائج للقراءة فقط
│   ├── Schema/                         # Schema Builder
│   │   ├── Builder.php                 # create / alter / drop / استعلام البيانات الوصفية
│   │   ├── Blueprint.php               # تجميع الأعمدة ومعاملات المحرك
│   │   ├── Column.php                  # تعريف العمود
│   │   └── Grammar.php                 # ترجمة صيغة DDL
│   ├── Migration/                      # نظام المهاجرات
│   │   ├── Migration.php               # الصنف الأساسي للمهاجرة
│   │   ├── Migrator.php                # run / rollback / refresh
│   │   └── Repository.php              # قراءة جدول سجلات المهاجرات وكتابته وانتظار mutation
│   ├── ORM/                            # ORM
│   │   ├── Model.php                   # الصنف الأساسي لـ ActiveRecord
│   │   └── Collection.php              # مجموعة نماذج للقراءة فقط
│   ├── Pool/                           # حوض الاتصالات
│   │   ├── PoolInterface.php           # get / put / stats / close
│   │   ├── AbstractPool.php            # منطق الحوض المشترك (العدّ، المهلة، التعويض)
│   │   ├── SwoolePool.php              # قناة Coroutine في Swoole
│   │   ├── SwowPool.php                # قناة Coroutine في Swow
│   │   ├── WorkermanPool.php           # قناة Coroutine في Workerman
│   │   └── NoPool.php                  # النمط التقليدي FPM
│   ├── Transport/                      # طبقة النقل
│   │   ├── TransportInterface.php      # send / close
│   │   └── HttpTransport.php           # Guzzle HTTP، ربط المعاملات وFORMAT JSON
│   ├── Support/                        # Config / Quoter / Arr / Pet
│   ├── Exceptions/                     # منظومة الاستثناءات (صنف أساسي واحد + 4 أصناف فرعية)
│   ├── Laravel/                        # ServiceProvider · Facade · أوامر Artisan
│   ├── ThinkPHP/                       # Service · Facade · أوامر
│   ├── Webman/                         # Service · نص التثبيت
│   ├── Hyperf/                         # ConfigProvider · حوض اتصالات Coroutine · أوامر
│   ├── Yii2/                           # مكوّن تطبيق · تسجيل تلقائي عبر Bootstrap
│   └── Yii3/                           # مدخل ميسَّر (يُسجَّل في DI من config/ بالجذر)
├── config/                             # Yii3 config-plugin: params.php / di.php
├── tests/                              # اختبارات PHPUnit، الدلائل مطابقة لـ src
├── docs/                               # مخططات ووثائق
└── composer.json
```

## تصميم البنية

![clickhouse-php تصميم البنية: طبقة المدخل، طبقة البناء، طبقة العميل، طبقة حوض الاتصالات، طبقة النقل، الطبقة الداعمة](architecture.svg)

تنقسم من الأعلى إلى الأسفل إلى ست طبقات، وكل طبقة تعتمد فقط على الواجهة المجردة للطبقة التي تحتها:

| الطبقة | المسؤولية | الأنواع الأساسية |
|----|------|----------|
| طبقة المدخل | الواجهة وتكييف الأطر | `ClickHouse`، ست محوّلات أطر |
| طبقة البناء | تجميع الاستعلامات وDDL، دون إنتاج IO | `Query\Builder`، `Schema\Builder`، `ORM\Model`، `Migration\Migrator` |
| طبقة العميل | إدارة اتصالات متعددة ومدخل التنفيذ | `Manager`، `HttpClient`، `PooledClient` |
| طبقة حوض الاتصالات | إعادة استخدام الاتصالات وحد التزامن | `PoolInterface`، `AbstractPool`، `NoPool` |
| طبقة النقل | ترميز البروتوكول وفك ترميزه وتعيين الأخطاء | `HttpTransport` |
| الطبقة الداعمة | الإعداد والتهريب والاستثناءات والسجلات | `Support\*`، `Exceptions\*`، PSR-3 `LoggerInterface` |

## تصميم الوظائف

![clickhouse-php تصميم الوظائف: منشئ الاستعلامات، Schema Builder، نظام المهاجرات، ORM، حوض الاتصالات، تكامل الأطر](features.svg)

## دورة الحياة

![clickhouse-php دورة الحياة: مسار الاستعلام في تسع خطوات، فروع الاستثناءات، ودورة حياة المهاجرات](lifecycle.svg)

## التثبيت

```bash
composer require erikwang2013/clickhouse-php
```

- PHP >= 8.0 (تم التحقق على 8.0–8.6؛ تغطي CI إصدار PHP 8.6)
- الامتداد: `mbstring`
- الاعتماديات: `guzzlehttp/guzzle ^7.0 || ^8.0`، `psr/log ^3.0`

تشغيل الاختبارات: `composer test` (أو `vendor/bin/phpunit --no-coverage`)، 469 اختبارًا و1025 تأكيدًا، جميعها تنجح على PHP 8.5 و8.6.

## البدء السريع

### الاستخدام المستقل (PHP الأصلي)

لا يعتمد على أي إطار. التهيئة بمتغيرات البيئة `CLICKHOUSE_*` بسطر واحد:

```php
use Erikwang2013\ClickHouse\ClickHouse;

ClickHouse::bootstrap();   // يعادل ClickHouse::setManager(Manager::fromEnv())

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

الإعدادات التي لا تغطيها متغيرات البيئة (اتصالات متعددة، وضبط حوض الاتصالات) تُمرَّر صراحةً عبر `Manager`:

```php
use Erikwang2013\ClickHouse\ClickHouse;
use Erikwang2013\ClickHouse\Client\Manager;

// الإعداد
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
            'https'    => false,         // true يعني استخدام HTTPS
        ],
    ],
    'pool' => [
        'min_connections'    => 2,
        'max_connections'    => 16,
        'connection_timeout' => 5.0,
    ],
];

// التهيئة
$manager = new Manager($config);
ClickHouse::setManager($manager);

// استعلام
$rows = ClickHouse::table('logs')
    ->where('date', '>=', '2024-01-01')
    ->whereIn('level', ['error', 'warn'])
    ->orderBy('timestamp', 'desc')
    ->limit(100)
    ->get();

foreach ($rows as $row) {
    echo $row['message'];
}

// SQL خام
$result = ClickHouse::query('SELECT count(*) AS cnt FROM logs WHERE date = ?', ['2024-01-01']);
echo $result->first()['cnt'];

// التجميع
$count = ClickHouse::table('logs')->where('level', 'error')->count();
$avgDuration = ClickHouse::table('logs')->avg('duration');
```

### إدراج البيانات

```php
// صف واحد
ClickHouse::table('logs')->insert([
    'date'      => '2024-01-01',
    'level'     => 'info',
    'message'   => 'hello',
    'duration'  => 12.5,
]);

// دفعة
ClickHouse::table('logs')->insert([
    ['date' => '2024-01-01', 'level' => 'info',  'message' => 'a', 'duration' => 1.2],
    ['date' => '2024-01-02', 'level' => 'error', 'message' => 'b', 'duration' => 3.4],
]);
```

### إنشاء الجداول (Schema Builder)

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

// حذف الجدول
ClickHouse::schema()->drop('logs');

// تعديل الجدول
ClickHouse::schema()->alter('logs', function ($table) {
    $table->nullable('source', 'String');
});
```

### المهاجرات

أنشئ ملف مهاجرة (مثل `2026_05_27_000000_create_logs_table.php`):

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

تشغيل المهاجرات:

```php
use Erikwang2013\ClickHouse\Migration\Migrator;
use Erikwang2013\ClickHouse\Migration\Repository;

$client = ClickHouse::getManager()->connection();
$repository = new Repository($client);
$migrator = new Migrator($client, $repository, '/path/to/migrations');

$migrator->install();   // إنشاء جدول سجلات المهاجرات
$migrator->run();       // تنفيذ المهاجرات المعلّقة
$migrator->rollback();  // التراجع عن الدفعة الأخيرة
$migrator->refresh();   // التراجع ثم إعادة التنفيذ
```

### ORM

```php
use Erikwang2013\ClickHouse\ORM\Model;

class Log extends Model
{
    protected string $table = 'logs';
    protected string $connection = 'default';
}

// استعلام
$logs = Log::where('level', 'error')
    ->orderBy('timestamp', 'desc')
    ->limit(50)
    ->get();

// جلب سجل واحد
$log = Log::find(123);

// التجميع
$total = Log::where('date', '>=', '2024-01-01')->count();

// إدراج دفعة
Log::insert([
    ['date' => '2024-01-01', 'level' => 'info'],
    ['date' => '2024-01-02', 'level' => 'error'],
]);
```

### اتصالات متعددة

```php
$config = [
    'default' => 'default',
    'connections' => [
        'default' => ['driver' => 'http', 'host' => 'ch1.example.com', 'port' => 8123],
        'analytics' => ['driver' => 'http', 'host' => 'ch2.example.com', 'port' => 8123],
    ],
];

$manager = new Manager($config);

// استخدام اتصال محدد
ClickHouse::connection('analytics')->table('events')->get();
ClickHouse::table('events', 'analytics')->get();
```

## تكامل الأطر

### Laravel

يُنشر ملف الإعداد تلقائيًا، ويكتشف Composer الـ ServiceProvider تلقائيًا.

```bash
php artisan vendor:publish --tag=clickhouse-config
```

```php
use Erikwang2013\ClickHouse\Laravel\Facades\ClickHouse;

ClickHouse::table('logs')->where('level', 'error')->get();
```

أوامر Artisan:

```bash
php artisan clickhouse:table-list
php artisan clickhouse:migration:install
php artisan clickhouse:migration:run
```

### ThinkPHP

سجّل الخدمة في `app/service.php`:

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

بعد التسجيل يربط الحاوية الاسم `clickhouse` بنسخة `Manager`؛ وعند غياب `config/clickhouse.php` يُستخدم إعداد الحزمة الافتراضي (يقرأ متغيرات البيئة `CLICKHOUSE_*`)، ويمكن نسخ الملف إلى `config/clickhouse.php` في التطبيق لتجاوزه. تم التحقق على ThinkPHP 8.1 باكتشاف الخدمة وأمر `clickhouse:table-list`.

### Webman

عند تثبيت الإضافة في Webman، تُنسخ الإعدادات إلى `config/plugin/erikwang2013/clickhouse-php/app.php` وتُحمَّل تلقائيًا. إن لم تكن منسوخة، انسخ `vendor/erikwang2013/clickhouse-php/src/Webman/config/clickhouse.php` يدويًا إلى ذلك المسار، أو استخدم متغيرات البيئة `CLICKHOUSE_*`.

```php
use Erikwang2013\ClickHouse\Webman\ClickHouseService;

ClickHouseService::table('logs')->where('level', 'error')->get();
```

### Hyperf

يُكتشف تلقائيًا عبر `ConfigProvider`، ويدعم حقن التبعيات وحوض اتصالات Coroutine.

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

سطر bootstrap واحد يكفي للاندماج دون أي إعداد (عبر متغيّرات البيئة `CLICKHOUSE_*`)، ويعمل في web وconsole معًا:

```php
// config/web.php، config/console.php
'bootstrap' => ['Erikwang2013\ClickHouse\Yii2\Bootstrap'],
```

ويمكن أيضًا تسجيله كمكوّن تطبيق كالمعتاد مع تمرير معاملات الاتصال بنفسك:

```php
// config/web.php
'components' => [
    'clickhouse' => [
        'class' => \Erikwang2013\ClickHouse\Yii2\ClickHouse::class,
        'config' => require __DIR__ . '/clickhouse.php',   // مصفوفة إعداد Manager، انظر «مرجع الإعداد»
    ],
],
```

```php
Yii::$app->clickhouse->table('logs')->where('level', 'error')->get();
ClickHouse::table('logs')->get();   // الواجهة الساكنة: تتاح أيضًا بعد تهيئة المكوّن
```

كلا المدخلين يتشاركان Manager واحدًا؛ وإذا بقي `config` فارغًا تُقرأ متغيّرات البيئة `CLICKHOUSE_*`.

### Yii3

تأتي الحزمة بـ `config/params.php` و`config/di.php`، وبمجرد تثبيت `yiisoft/config` يُدمجان تلقائيًا، دون حاجة إلى تسجيل.

```php
// تجاوز معاملات الاتصال في config/params.php على جهة التطبيق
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

عند الحاجة إلى اتصالات متعددة أو حوض اتصالات أو العميل الأدنى، احقن `Erikwang2013\ClickHouse\Client\Manager` (وهو مسجَّل أيضًا).

## مرجع منشئ الاستعلامات

| الطريقة | الوصف |
|------|------|
| `table($name)` / `from($name)` | تحديد اسم الجدول |
| `select([...])` / `selectRaw($expr)` | أعمدة SELECT. أسماء الأعمدة في `select()` تُوضع بين علامتي اقتباس خلفيتين (فتعمل الكلمات المحجوزة مثل `` `order` ``)، والاسم المستعار `id as uid` يُقتبس طرفاه كلٌّ على حدة؛ لكتابة دالة أو استعلام فرعي استخدم `selectRaw()` أو `Expression` |
| `where($col, $op, $val)` | شرط (عند تمرير معاملين تكون `$op` افتراضيًا `=`). وإذا كانت القيمة `null` تُحوَّل تلقائيًا إلى `IS NULL` / `IS NOT NULL` |
| `orWhere($col, $op, $val)` | شرط OR |
| `whereIn($col, $arr)` / `whereNotIn($col, $arr)` | IN / NOT IN |
| `whereBetween($col, [$min, $max])` | BETWEEN |
| `whereNull($col)` / `whereNotNull($col)` | IS NULL / IS NOT NULL |
| `whereRaw($sql)` | WHERE خام (لا تمرّر مدخلات المستخدم) |
| `prewhere($col, $op, $val)` | PREWHERE، وموضعه قبل WHERE (أنجع وسيلة لتقليص المسح في ClickHouse) |
| `orderBy($col, $dir)` | الترتيب (ASC افتراضيًا) |
| `groupBy(...$cols)` | التجميع |
| `having($col, $op, $val)` / `havingRaw($sql)` | HAVING، وموضعه بعد GROUP BY. ويعامل `having()` أسماء الأعمدة كمعرّفات فيقتبسها؛ أما شروط التجميع (مثل `count() > 100`) فاستخدم لها `havingRaw()` أو `new Expression('count()')` |
| `limit($n)` / `offset($n)` | ترقيم الصفحات |
| `final()` | الدمج وإزالة التكرار عند القراءة (مثل ReplacingMergeTree) |
| `sample($ratio)` | أخذ عيّنة SAMPLE، مثل `sample(0.1)` |
| `settings([...])` | إعدادات SETTINGS على مستوى الاستعلام، مثل `settings(['max_execution_time' => 30])` |
| `count()` / `sum($col)` / `avg($col)` / `min($col)` / `max($col)` | التجميع |
| `insert($data)` | إدراج (صف واحد أو دفعة). يجب أن تتطابق أعمدة كل الصفوف في الدفعة الواحدة؛ فنقص عمود أو زيادته يُطلق خطأً مباشرًا (تجنّبًا لكتابة القيم في مواضع خاطئة) |
| `delete()` | حذف (يُترجم إلى `ALTER TABLE ... DELETE`، و**يجب أن يحمل WHERE**، وإلا رُمي استثناء) |
| `get()` | تنفيذ الاستعلام وإرجاع Result |
| `first()` | إرجاع أول سجل |
| `toSql()` | الحصول على SQL المُولَّد |

### مجموعات النتائج الكبيرة والقراءة المتدفقة

يحلّل `get()` مجموعة النتائج كاملة إلى مصفوفة PHP، بحجم ذاكرة يقارب 7 أضعاف حجم الاستجابة (قياس فعلي على جدول ضيّق من 5 أعمدة: 93 بايت/صف في الحمولة → 677 بايت/صف بعد فك الترميز، أي نحو 73 ميغابايت لـ 100 ألف صف). وعند كبر حجم البيانات استخدم `stream()` للاستهلاك صفًا صفًا، فيصبح حجم الذاكرة مستقلًا عن حجم مجموعة النتائج:

```php
use Erikwang2013\ClickHouse\Client\StreamingClientInterface;

$client = ClickHouse::client();           // استخدمه عند الحاجة إلى العميل الأدنى (connection() يُرجع منشئًا)
if ($client instanceof StreamingClientInterface) {
    foreach ($client->stream('SELECT * FROM logs') as $row) {   // FORMAT JSONEachRow
        echo $row['message'], PHP_EOL;
    }
}

// للاستعلامات التي تحمل FORMAT خاصًا بها (CSV/TSV وما شابه) استخدم raw()، فيُؤخذ جسم الاستجابة كما هو
$csv = $client->raw('SELECT * FROM logs FORMAT CSV');
```

يعمل `stream()` أيضًا في وضع الحوض: يُعاد الاتصال عند انتهاء استهلاك المولِّد (أو عند تدميره بالخروج المبكر من الحلقة).

### مداخل SQL الأصلي

المداخل التالية قنوات SQL أصلي تُلصق **كما هي**، وتمرير مدخلات المستخدم فيها يعني تسليم قاعدة البيانات: `selectRaw()`، و`whereRaw()`، و`havingRaw()`، و`new Expression($sql)`، وقيم `Blueprint::settings()`، وسلاسل أنواع الأعمدة مثل `$table->string('col')` (`array($name, $type)`). المعرّفات والقيم نفسها مهرَّبة (أسماء الأعمدة بين علامتي اقتباس خلفيتين، والقيم حسب النوع)، أما أجزاء SQL الأصلية فلا تُعالَج إطلاقًا.

يمكن تمرير `Expression` إلى `select()` (داخل المصفوفة) و`where()` و`prewhere()` و`having()` و`orderBy()` و`groupBy()`، لاستخدام تعبيرات مثل `rand()` و`toStartOfHour(ts)`.

## أنواع أعمدة Schema

| الطريقة | نوع ClickHouse |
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

## مرجع الإعداد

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

بخصوص حوض الاتصالات: لا يُطبَّق إعداد `pool` إلا عند **وجود قناة Coroutine متاحة** (Swoole / Swow / Workerman)، أما في البيئات المتزامنة مثل FPM فيُتجاهَل ويجري الاتصال مباشرةً، دون أن يضيف لك حدًّا للتزامن. كما أن مشغّل HTTP يستخدم Guzzle المتزامن، فالفائدة الفعلية من الحوض هي «تحديد عدد الاتصالات المتزامنة + إعادة استخدام كائنات الاتصال»، و**لا يتحول تلقائيًا إلى غير حظر** —— ولتحقيق عدم الحظر فعليًا لا بد من تمكين خطّاف curl في Swoole بنفسك (`Swoole\Runtime::enableCoroutine(SWOOLE_HOOK_NATIVE_CURL)`، وهو ليس ضمن `SWOOLE_HOOK_ALL`) أو استخدام CoroutineHandler من hyperf/guzzle. ويمكن تحديده صراحةً عبر `pool.driver` بالقيم `swoole|swow|workerman|none`.

## متغيرات البيئة

| المتغير | القيمة الافتراضية | الوصف |
|------|--------|------|
| `CLICKHOUSE_CONNECTION` | default | اسم الاتصال الافتراضي |
| `CLICKHOUSE_HOST` | localhost | عنوان المضيف |
| `CLICKHOUSE_PORT` | 8123 | منفذ HTTP |
| `CLICKHOUSE_DB` | default | اسم قاعدة البيانات |
| `CLICKHOUSE_USER` | default | اسم المستخدم |
| `CLICKHOUSE_PASS` | — | كلمة المرور |
| `CLICKHOUSE_TIMEOUT` | 30 | مهلة الاتصال (ثانية) |
| `CLICKHOUSE_HTTPS` | false | هل يُستخدم HTTPS (كلمة المرور تُنقل نصًا صريحًا عند false) |
| `CLICKHOUSE_DRIVER` | http | نوع المشغّل |
| `CLICKHOUSE_POOL_MIN` | 2 | الحد الأدنى للاتصالات |
| `CLICKHOUSE_POOL_MAX` | 16 | الحد الأقصى للاتصالات |
| `CLICKHOUSE_POOL_TIMEOUT` | 5.0 | مهلة أخذ الاتصال (ثانية) |

تُقرأ المتغيرات أعلاه في PHP الأصلي بواسطة `ClickHouse::bootstrap()` / `Manager::fromEnv()`، وتقرأ ملفات إعداد الأطر الستة نفس أسماء المتغيرات (بما فيها `CLICKHOUSE_HTTPS`).

## معالجة الاستثناءات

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
    // مشكلة اتصال أو مهلة
} catch (QueryException $e) {
    echo $e->getMessage();
    echo $e->getSql();      // SQL الأصلي
} catch (ClickHouseException $e) {
    // استثناءات أخرى
}
```

## دعم المشروع

| WeChat | Alipay |
|------|--------|
| ![WeChat Pay](../../weixinpay.png) | ![Alipay](../../alipay.png) |

شكرًا لدعمكم!

## الترخيص

MIT License.  Copyright (c) 2026 erik [erik@erik.xyz](mailto:erik@erik.xyz) — https://erik.xyz
