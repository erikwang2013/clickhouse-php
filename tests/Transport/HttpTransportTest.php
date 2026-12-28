<?php

/*
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */


namespace Erikwang2013\ClickHouse\Tests\Transport;

use Erikwang2013\ClickHouse\Exceptions\ConnectionException;
use Erikwang2013\ClickHouse\Exceptions\QueryException;
use Erikwang2013\ClickHouse\Support\Config;
use Erikwang2013\ClickHouse\Transport\HttpTransport;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\PumpStream;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;
use Mockery;
use PHPUnit\Framework\TestCase;

class HttpTransportTest extends TestCase
{
    private function makeConfig(array $overrides = []): Config
    {
        return new Config(array_merge([
            'host' => 'localhost',
            'port' => 8123,
            'username' => 'default',
            'password' => '',
            'database' => 'default',
        ], $overrides));
    }

    private function makeTransport(array $overrides = []): HttpTransport
    {
        return new HttpTransport($this->makeConfig($overrides));
    }

    private function injectClient(HttpTransport $transport, Client $client): void
    {
        $ref = new \ReflectionProperty($transport, 'httpClient');
        $ref->setValue($transport, $client);
    }

    public function testSendReturnsDataOnSuccess(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => 'SELECT 1 FORMAT JSON'])
            ->andReturn(new Response(200, [], '{"data":[{"id":1}]}'));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame([['id' => 1]], $transport->send('SELECT 1'));
    }

    public function testSendReturnsFullDecodedBodyWhenNoDataKey(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andReturn(new Response(200, [], '{"statistics":{"elapsed":0.1}}'));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame(['statistics' => ['elapsed' => 0.1]], $transport->send('SELECT 1'));
    }

    public function testSendReturnsEmptyArrayForEmptyData(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andReturn(new Response(200, [], '{"data":[]}'));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame([], $transport->send('SELECT 1'));
    }

    public function testSendBindsParamsBeforePosting(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => "SELECT * FROM t WHERE id = 1 AND name = 'test' FORMAT JSON"])
            ->andReturn(new Response(200, [], '{"data":[]}'));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame([], $transport->send('SELECT * FROM t WHERE id = ? AND name = ?', [1, 'test']));
    }

    public function testSendErrorStatusThrowsQueryException(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => 'SELECT 1 FORMAT JSON'])
            ->andReturn(new Response(500, [], 'Server error'));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        try {
            $transport->send('SELECT ?', [1]);
            $this->fail('expected QueryException');
        } catch (QueryException $e) {
            $this->assertSame('ClickHouse query error [500]: Server error', $e->getMessage());
            $this->assertSame(500, $e->getCode());
            // 异常里保留调用方写的 SQL 与绑定，不是加了 FORMAT 后缀的那条
            $this->assertSame('SELECT ?', $e->getSql());
            $this->assertSame([1], $e->getBindings());
        }
    }

    public function testSendErrorStatusTruncatesLongBody(): void
    {
        $body = str_repeat('x', 600);
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andReturn(new Response(400, [], $body));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        try {
            $transport->send('SELECT 1');
            $this->fail('expected QueryException');
        } catch (QueryException $e) {
            $this->assertStringStartsWith('ClickHouse query error [400]: ' . str_repeat('x', 500), $e->getMessage());
            $this->assertStringEndsWith('... (truncated)', $e->getMessage());
        }
    }

    public function testSendErrorBodyReadIsBounded(): void
    {
        $read = 0;
        $remaining = 100000;
        $body = new PumpStream(function (int $length) use (&$read, &$remaining): string|false {
            if ($remaining <= 0) {
                return false;
            }
            $chunk = str_repeat('y', min($length, 4096, $remaining));
            $remaining -= strlen($chunk);
            $read += strlen($chunk);
            return $chunk;
        });

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andReturn(new Response(500, [], $body));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        try {
            $transport->send('SELECT 1');
            $this->fail('expected QueryException');
        } catch (QueryException $e) {
            $this->assertStringEndsWith('... (truncated)', $e->getMessage());
            // 错误预览最多只需 500 个 4 字节字符 + 1 字节判断截断，不能把整个响应体读进内存
            $this->assertLessThanOrEqual(500 * 4 + 1, $read);
        }
    }

    public function testSendConnectExceptionThrowsConnectionException(): void
    {
        $connectException = new ConnectException('Connection refused', new Request('POST', 'http://localhost:8123/'));

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andThrow($connectException);

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        try {
            $transport->send('SELECT 1');
            $this->fail('expected ConnectionException');
        } catch (ConnectionException $e) {
            $this->assertSame('ClickHouse connection failed: unable to connect to server.', $e->getMessage());

            // 不能挂原始 Guzzle 异常：它的 Request 带着 X-ClickHouse-Key，递归 dump previous 会打出密码
            $previous = $e->getPrevious();
            $this->assertInstanceOf(\RuntimeException::class, $previous);
            $this->assertNotSame($connectException, $previous);
            $this->assertStringNotContainsString('X-ClickHouse', $previous->getMessage());
            $this->assertNull($previous->getPrevious());
        }
    }

    // ---- FORMAT 子句只加在会返回结果集的语句上（写入路径的回归测试）----

    public function testSendDoesNotAppendFormatToInsert(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => 'INSERT INTO `t` (`a`, `b`) VALUES (1, 2)'])
            ->andReturn(new Response(200, [], ''));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame('', $transport->send('INSERT INTO `t` (`a`, `b`) VALUES (1, 2)'));
    }

    public function testSendDoesNotAppendFormatToDdlOrAlter(): void
    {
        foreach (['CREATE TABLE t (a UInt8) ENGINE = Memory', 'ALTER TABLE t DELETE WHERE a = 1', 'DROP TABLE t'] as $sql) {
            $client = Mockery::mock(Client::class);
            $client->shouldReceive('post')->once()->with('', ['body' => $sql])->andReturn(new Response(200, [], ''));

            $transport = $this->makeTransport();
            $this->injectClient($transport, $client);

            $this->assertSame('', $transport->send($sql), $sql);
        }
    }

    public function testSendAppendsFormatAfterLeadingComment(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => "/* hint */ SELECT 1 FORMAT JSON"])
            ->andReturn(new Response(200, [], '{"data":[]}'));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame([], $transport->send('/* hint */ SELECT 1'));
    }

    public function testSendAppendsFormatAfterLeadingHashComment(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => "# hint\nSELECT 1 FORMAT JSON"])
            ->andReturn(new Response(200, [], '{"data":[]}'));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame([], $transport->send("# hint\nSELECT 1"));
    }

    public function testSendKeepsUserSpecifiedFormat(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => 'SELECT 1 FORMAT CSV'])
            ->andReturn(new Response(200, [], "1\n"));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        // 非 JSON 响应原样返回，交由上层决定（不静默丢成空集）
        $this->assertSame("1\n", $transport->send('SELECT 1 FORMAT CSV'));
    }

    public function testSendAppendsFormatBeforeTrailingSemicolon(): void
    {
        foreach (['SELECT 1;', 'SELECT 1;  ', "SELECT 1;\n"] as $sql) {
            $client = Mockery::mock(Client::class);
            $client->shouldReceive('post')->once()
                ->with('', ['body' => 'SELECT 1 FORMAT JSON'])
                ->andReturn(new Response(200, [], '{"data":[]}'));

            $transport = $this->makeTransport();
            $this->injectClient($transport, $client);

            $this->assertSame([], $transport->send($sql), $sql);
        }
    }

    public function testSendInsertsFormatBeforeTrailingComments(): void
    {
        $cases = [
            'SELECT 1 -- note' => 'SELECT 1 FORMAT JSON -- note',
            'SELECT 1 /* note */' => 'SELECT 1 FORMAT JSON /* note */',
            "SELECT 1;\n-- note" => "SELECT 1 FORMAT JSON\n-- note",
            "SELECT '--x'" => "SELECT '--x' FORMAT JSON",
        ];

        foreach ($cases as $sql => $expectedBody) {
            $client = Mockery::mock(Client::class);
            $client->shouldReceive('post')->once()
                ->with('', ['body' => $expectedBody])
                ->andReturn(new Response(200, [], '{"data":[]}'));

            $transport = $this->makeTransport();
            $this->injectClient($transport, $client);

            $this->assertSame([], $transport->send($sql), $sql);
        }
    }

    public function testSendKeepsUserFormatBeforeTrailingComment(): void
    {
        $sql = 'SELECT 1 FORMAT CSV /* note */';
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => $sql])
            ->andReturn(new Response(200, [], "1\n"));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->assertSame("1\n", $transport->send($sql));
    }

    public function testSendStreamParsesJsonLines(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->with('', ['body' => 'SELECT * FROM t FORMAT JSONEachRow', 'stream' => true])
            ->andReturn(new Response(200, [], Utils::streamFor("{\"id\":1}\n{\"id\":2}\n{\"id\":3}")));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $rows = iterator_to_array($transport->sendStream('SELECT * FROM t'), false);

        $this->assertSame([['id' => 1], ['id' => 2], ['id' => 3]], $rows);
    }

    public function testSendStreamHandlesMultipleChunks(): void
    {
        $lines = [];
        for ($i = 1; $i <= 10000; $i++) {
            $lines[] = '{"id":' . $i . '}';
        }

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andReturn(new Response(200, [], Utils::streamFor(implode("\n", $lines) . "\n")));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $rows = iterator_to_array($transport->sendStream('SELECT * FROM t'), false);

        $this->assertCount(10000, $rows);
        $this->assertSame(['id' => 1], $rows[0]);
        $this->assertSame(['id' => 10000], $rows[9999]);
    }

    public function testSendStreamRejectsMalformedJsonLine(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andReturn(new Response(200, [], Utils::streamFor("{\"id\":1}\nCode: 241. DB::Exception: bad\n")));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        try {
            iterator_to_array($transport->sendStream('SELECT * FROM t WHERE id = ?', [1]), false);
            $this->fail('expected QueryException');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Code: 241. DB::Exception: bad', $e->getMessage());
            $this->assertSame('SELECT * FROM t WHERE id = ?', $e->getSql());
            $this->assertSame([1], $e->getBindings());
        }
    }

    // ---- 绑定 ----

    public function testBindParamsIgnoresPlaceholderInsideQuotedIdentifier(): void
    {
        $transport = $this->makeTransport();

        $ref = new \ReflectionMethod($transport, 'bindParams');

        $this->assertSame(
            'SELECT * FROM `we?ird` WHERE id = 7',
            $ref->invoke($transport, 'SELECT * FROM `we?ird` WHERE id = ?', [7])
        );
        $this->assertSame(
            'SELECT "a?b" FROM t WHERE x = 1',
            $ref->invoke($transport, 'SELECT "a?b" FROM t WHERE x = ?', [1])
        );
    }

    public function testBindParamsIgnoresPlaceholdersInsideLineComments(): void
    {
        $transport = $this->makeTransport();

        $ref = new \ReflectionMethod($transport, 'bindParams');

        $sql = "SELECT * FROM t -- was it ?\nWHERE id = ?";

        $this->assertSame(
            "SELECT * FROM t -- was it ?\nWHERE id = 7",
            $ref->invoke($transport, $sql, [7])
        );
    }

    public function testBindParamsIgnoresPlaceholdersInsideHashComments(): void
    {
        $transport = $this->makeTransport();

        $ref = new \ReflectionMethod($transport, 'bindParams');

        $sql = "SELECT * FROM t # was it ?\nWHERE id = ?";

        $this->assertSame(
            "SELECT * FROM t # was it ?\nWHERE id = 7",
            $ref->invoke($transport, $sql, [7])
        );
    }

    public function testBindParamsIgnoresPlaceholdersInsideBlockComments(): void
    {
        $transport = $this->makeTransport();

        $ref = new \ReflectionMethod($transport, 'bindParams');

        $sql = 'SELECT /* was it ? */ * FROM t WHERE id = ?';

        $this->assertSame(
            'SELECT /* was it ? */ * FROM t WHERE id = 7',
            $ref->invoke($transport, $sql, [7])
        );
    }

    public function testBindParamsThrowsOnExtraBindings(): void
    {
        $transport = $this->makeTransport();

        $ref = new \ReflectionMethod($transport, 'bindParams');

        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('Too many bindings');
        $ref->invoke($transport, 'SELECT 1', [1, 2]);
    }

    // ---- 配置校验与跳转 ----

    public function testCreateClientRefusesHostWithPortOrPath(): void
    {
        $transport = $this->makeTransport(['host' => '127.0.0.1:8124/x']);

        $ref = new \ReflectionMethod($transport, 'createClient');

        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('Invalid ClickHouse host');
        $ref->invoke($transport);
    }

    public function testCreateClientRefusesInvalidPort(): void
    {
        $transport = $this->makeTransport(['port' => 0]);

        $ref = new \ReflectionMethod($transport, 'createClient');

        $this->expectException(ConnectionException::class);
        $this->expectExceptionMessage('Invalid ClickHouse port');
        $ref->invoke($transport);
    }

    public function testCreateClientRejectsNonNumericPort(): void
    {
        $ref = new \ReflectionMethod($this->makeTransport(), 'createClient');

        foreach (['8123abc', 'abc', 8123.5, true] as $port) {
            try {
                $ref->invoke($this->makeTransport(['port' => $port]));
                $this->fail('expected ConnectionException for port ' . var_export($port, true));
            } catch (ConnectionException $e) {
                $this->assertStringContainsString('Invalid ClickHouse port', $e->getMessage());
            }
        }
    }

    public function testCreateClientAcceptsNumericStringPort(): void
    {
        $ref = new \ReflectionMethod($this->makeTransport(['port' => '8124']), 'createClient');
        $client = $ref->invoke($this->makeTransport(['port' => '8124']));

        $this->assertSame('http://localhost:8124/', (string) $client->getConfig('base_uri'));
    }

    public function testCreateClientDisablesRedirects(): void
    {
        $transport = $this->makeTransport();

        $ref = new \ReflectionMethod($transport, 'createClient');
        $client = $ref->invoke($transport);

        // 跟随跳转会把 X-ClickHouse-Key 转发给跳转目标
        $this->assertFalse($client->getConfig('allow_redirects'));
    }

    public function testSendTimeoutMapsToTimeoutException(): void
    {
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andThrow(new \GuzzleHttp\Exception\RequestException(
                'cURL error 28: Operation timed out after 30000 milliseconds',
                new Request('POST', 'http://localhost:8123/'),
            ));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->expectException(\Erikwang2013\ClickHouse\Exceptions\TimeoutException::class);
        $transport->send('SELECT 1');
    }

    /**
     * Guzzle 8 删掉了 getHandlerContext()，超时只能靠消息判断。
     * 仍去调该方法会触发 Error: Call to undefined method（Guzzle 7 下不会走到，跳过）。
     */
    public function testSendTimeoutMapsToTimeoutExceptionWithoutHandlerContext(): void
    {
        $class = \GuzzleHttp\Exception\NetworkTimeoutException::class;
        if (!class_exists($class)) {
            $this->markTestSkipped('Guzzle 8 起才有无 getHandlerContext() 的超时异常');
        }

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')->once()
            ->andThrow(new $class(
                'cURL error 28: Operation timed out after 30000 milliseconds',
                new Request('POST', 'http://localhost:8123/'),
            ));

        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $this->expectException(\Erikwang2013\ClickHouse\Exceptions\TimeoutException::class);
        $transport->send('SELECT 1');
    }

    public function testCloseResetsHttpClient(): void
    {
        $client = Mockery::mock(Client::class);
        $transport = $this->makeTransport();
        $this->injectClient($transport, $client);

        $transport->close();

        $ref = new \ReflectionProperty($transport, 'httpClient');
        $this->assertNull($ref->getValue($transport));
    }

    public function testCreateClientBuildsDefaultConfiguration(): void
    {
        $transport = $this->makeTransport();

        $ref = new \ReflectionMethod($transport, 'createClient');
        /** @var Client $client */
        $client = $ref->invoke($transport);

        $this->assertSame('http://localhost:8123/', (string) $client->getConfig('base_uri'));
        $this->assertSame('default', $client->getConfig('headers')['X-ClickHouse-User']);
        $this->assertSame('', $client->getConfig('headers')['X-ClickHouse-Key']);
        $this->assertSame('default', $client->getConfig('headers')['X-ClickHouse-Database']);
        $this->assertSame('text/plain', $client->getConfig('headers')['Content-Type']);
        $this->assertSame(30, $client->getConfig('timeout'));
        $this->assertFalse($client->getConfig('http_errors'));
    }

    public function testCreateClientUsesHttpsAndCustomConfig(): void
    {
        $transport = $this->makeTransport([
            'https' => true,
            'host' => 'ch.example.com',
            'port' => 8443,
            'username' => 'alice',
            'password' => 'secret',
            'database' => 'analytics',
            'timeout' => 5,
        ]);

        $ref = new \ReflectionMethod($transport, 'createClient');
        /** @var Client $client */
        $client = $ref->invoke($transport);

        $this->assertSame('https://ch.example.com:8443/', (string) $client->getConfig('base_uri'));
        $this->assertSame('alice', $client->getConfig('headers')['X-ClickHouse-User']);
        $this->assertSame('secret', $client->getConfig('headers')['X-ClickHouse-Key']);
        $this->assertSame('analytics', $client->getConfig('headers')['X-ClickHouse-Database']);
        $this->assertSame(5, $client->getConfig('timeout'));
    }

    public function testBindParamsReplacesPlaceholders(): void
    {
        $config = new Config([
            'host' => 'localhost',
            'port' => 8123,
            'username' => 'default',
            'password' => '',
            'database' => 'default',
        ]);

        $transport = new HttpTransport($config);

        $ref = new \ReflectionMethod($transport, 'bindParams');
        $result = $ref->invoke($transport, 'SELECT * FROM t WHERE id = ? AND name = ?', [1, 'test']);

        $this->assertSame("SELECT * FROM t WHERE id = 1 AND name = 'test'", $result);
    }

    public function testBindParamsQuotesNull(): void
    {
        $config = new Config([
            'host' => 'localhost', 'port' => 8123,
            'username' => 'default', 'password' => '', 'database' => 'default',
        ]);
        $transport = new HttpTransport($config);

        $ref = new \ReflectionMethod($transport, 'bindParams');
        $result = $ref->invoke($transport, 'SELECT * FROM t WHERE col = ?', [null]);

        $this->assertSame('SELECT * FROM t WHERE col = NULL', $result);
    }

    public function testBindParamsSkipsQuestionMarkInsideStringLiteral(): void
    {
        $config = new Config([
            'host' => 'localhost', 'port' => 8123,
            'username' => 'default', 'password' => '', 'database' => 'default',
        ]);
        $transport = new HttpTransport($config);

        $ref = new \ReflectionMethod($transport, 'bindParams');
        $result = $ref->invoke($transport, "SELECT * FROM t WHERE note = 'what?' AND id = ?", [5]);

        $this->assertSame("SELECT * FROM t WHERE note = 'what?' AND id = 5", $result);
    }

    public function testBindParamsMissingBindingThrows(): void
    {
        $config = new Config([
            'host' => 'localhost', 'port' => 8123,
            'username' => 'default', 'password' => '', 'database' => 'default',
        ]);
        $transport = new HttpTransport($config);

        $ref = new \ReflectionMethod($transport, 'bindParams');
        $this->expectException(\Erikwang2013\ClickHouse\Exceptions\QueryException::class);
        $ref->invoke($transport, 'SELECT * FROM t WHERE a = ? AND b = ?', [1]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
    }
}
