<?php

namespace Upstash\Vector\Tests\Unit;

use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Upstash\Vector\DataQuery;
use Upstash\Vector\DataUpsert;
use Upstash\Vector\Exceptions\OperationFailedException;
use Upstash\Vector\IndexNamespace;
use Upstash\Vector\Transporter\BaseUri;
use Upstash\Vector\Transporter\HttpTransporter;
use Upstash\Vector\VectorFetch;
use Upstash\Vector\VectorQuery;
use Upstash\Vector\VectorRange;
use Upstash\Vector\VectorUpdate;
use Upstash\Vector\VectorUpsert;

class NamespacePathTest extends TestCase
{
    /**
     * Runs every operation that has the namespace name in its path and returns the requested URLs.
     *
     * @return array<string>
     */
    private function requestedUrls(string $name): array
    {
        $client = $this->client();
        $index = $this->index($client, $name);

        foreach ($this->operations() as [, $operation]) {
            $operation($index);
        }

        return $client->urls;
    }

    /**
     * @return array<array{string, \Closure(IndexNamespace): mixed}>
     */
    private function operations(): array
    {
        return [
            ['upsert', fn (IndexNamespace $index) => $index->upsert(new VectorUpsert('1', [0.1]))],
            ['upsert-data', fn (IndexNamespace $index) => $index->upsertData(new DataUpsert('1', 'data'))],
            ['query', fn (IndexNamespace $index) => $index->query(new VectorQuery([0.1]))],
            ['query', fn (IndexNamespace $index) => $index->queryMany([])],
            ['query-data', fn (IndexNamespace $index) => $index->queryData(new DataQuery('data'))],
            ['fetch', fn (IndexNamespace $index) => $index->fetch(new VectorFetch(['1']))],
            ['random', fn (IndexNamespace $index) => $index->random()],
            ['range', fn (IndexNamespace $index) => $index->range(new VectorRange(1))],
            ['update', fn (IndexNamespace $index) => $index->update(new VectorUpdate('1', [0.1]))],
            ['delete', fn (IndexNamespace $index) => $index->delete(['1'])],
            ['reset', fn (IndexNamespace $index) => $index->reset()],
            ['delete-namespace', fn (IndexNamespace $index) => $index->deleteNamespace()],
        ];
    }

    private function index(ClientInterface $client, string $name): IndexNamespace
    {
        return new IndexNamespace($name, new HttpTransporter($client, new BaseUri('https://example.com')));
    }

    /**
     * @return ClientInterface&object{urls: array<string>}
     */
    private function client(): ClientInterface
    {
        return new class implements ClientInterface
        {
            /** @var array<string> */
            public array $urls = [];

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->urls[] = (string) $request->getUri();

                return new Response(200, [], '{"result": null}');
            }
        };
    }

    #[DataProvider('acceptedNames')]
    public function test_name_is_a_single_path_segment(string $name, string $segment): void
    {
        $expected = array_map(
            fn (string $path) => "https://example.com/$path/$segment",
            array_column($this->operations(), 0),
        );

        $this->assertSame($expected, $this->requestedUrls($name));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function acceptedNames(): array
    {
        return [
            'letters, digits, dash and underscore' => ['my-name_1', 'my-name_1'],
            'dot' => ['tenant.a', 'tenant.a'],
            'consecutive dots' => ['a..b', 'a..b'],
            'question mark' => ['a?b', 'a%3Fb'],
            'hash' => ['a#b', 'a%23b'],
            'space' => ['a b', 'a%20b'],
            'colon and at sign' => ['user:1@example.com', 'user%3A1%40example.com'],
            'plus and equals' => ['a+b=c', 'a%2Bb%3Dc'],
            'non-ASCII' => ['é', '%C3%A9'],
            'surrounding whitespace' => [" name\n", 'name'],
        ];
    }

    #[DataProvider('rejectedNames')]
    public function test_name_is_rejected_before_sending_a_request(string $name, string $message): void
    {
        $client = $this->client();
        $index = $this->index($client, $name);

        foreach ($this->operations() as [$path, $operation]) {
            try {
                $operation($index);
                $this->fail("$path did not reject the name");
            } catch (OperationFailedException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }

        $this->assertSame([], $client->urls);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rejectedNames(): array
    {
        return [
            'single dot' => ['.', '"." or ".."'],
            'double dot' => ['..', '"." or ".."'],
            'double dot with whitespace' => ['.. ', '"." or ".."'],
            'slash' => ['a/b', '"/" or "\"'],
            'backslash' => ['a\b', '"/" or "\"'],
            'percent' => ['100%', 'without percent-encoding'],
            'percent-encoded' => ['a%20b', 'without percent-encoding'],
            'tab' => ["a\tb", 'control characters'],
            'new line' => ["a\nb", 'control characters'],
            'null byte' => ["a\0b", 'control characters'],
            'delete' => ["a\x7Fb", 'control characters'],
        ];
    }

    public function test_default_namespace_has_no_name_in_the_path(): void
    {
        $client = $this->client();
        $index = $this->index($client, '');

        $index->fetch(new VectorFetch(['1']));
        $index->reset();

        $this->assertSame(['https://example.com/fetch', 'https://example.com/reset'], $client->urls);
    }
}
