<?php

declare(strict_types=1);

namespace CommuniQate\Workspaces\Tests;

use CommuniQate\Workspaces\Client;
use CommuniQate\Workspaces\Exception\ApiException;
use CommuniQate\Workspaces\Http\CurlTransport;
use CommuniQate\Workspaces\Http\Response;
use CommuniQate\Workspaces\Http\Transport;
use CommuniQate\Workspaces\Http\Upload;
use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response as PsrResponse;
use PHPUnit\Framework\TestCase;

final class ResponseHeadersTest extends TestCase
{
    /** @var list<Response> */
    private array $seen = [];

    private function client(PsrResponse ...$responses): Client
    {
        return new Client('test-key', 'workspace', new Guzzle(['handler' => HandlerStack::create(new MockHandler($responses))]));
    }

    private function remember(Response $response): void
    {
        $this->seen[] = $response;
    }

    public function testEveryResponseReachesTheFunctionWithItsHeaders(): void
    {
        $client = $this->client(
            new PsrResponse(200, ['X-Access-Ends-At' => '2027-01-14T08:00:00Z', 'X-RateLimit-Remaining' => '249'], '{"id":"channel"}'),
            new PsrResponse(204),
            new PsrResponse(429, ['Retry-After' => '30'], '{"error":{"code":"rate_limited","message":"Wait"}}'),
        )->onResponse($this->remember(...));

        self::assertSame(['id' => 'channel'], $client->channels()->get('channel'));
        $client->metaFields()->delete('field');
        try {
            $client->contacts()->list();
            self::fail();
        } catch (ApiException $e) {
            self::assertSame('30', $e->retryAfter);
        }

        self::assertSame([200, 204, 429], array_map(fn (Response $response): int => $response->status, $this->seen));
        self::assertSame('2027-01-14T08:00:00Z', $this->seen[0]->header('x-access-ends-at'));
        self::assertSame('249', $this->seen[0]->header('X-RateLimit-Remaining'));
        self::assertNull($this->seen[1]->header('X-Access-Ends-At'));
        self::assertSame('30', $this->seen[2]->header('Retry-After'));
    }

    public function testEveryPageOfAnIterationReachesTheFunction(): void
    {
        $page = fn (int $number, ?string $next): PsrResponse => new PsrResponse(200, ['X-Page' => (string) $number], json_encode([
            'data' => [['id' => $number]], 'meta' => ['current_page' => $number], 'links' => ['next' => $next],
        ]));

        iterator_to_array($this->client($page(1, 'next'), $page(2, null))->onResponse($this->remember(...))->contacts()->iterate(), false);

        self::assertSame(['1', '2'], array_map(fn (Response $response): ?string => $response->header('X-Page'), $this->seen));
    }

    public function testAnotherWorkspaceKeepsTheFunctionsAndTheOriginalClientHasNone(): void
    {
        $original = $this->client(...array_fill(0, 2, new PsrResponse(200, [], '{"id":"channel"}')));
        $second = 0;
        $listening = $original->onResponse($this->remember(...))->onResponse(function () use (&$second): void {
            $second++;
        });

        $listening->forWorkspace('other')->channels()->get('channel');
        $original->channels()->get('channel');

        self::assertSame([1, 1], [count($this->seen), $second]);
    }

    public function testATransportOfYourOwnMayLeaveTheHeadersOut(): void
    {
        $transport = new class implements Transport {
            public function send(string $method, string $url, array $headers, string|Upload|null $body): Response
            {
                return new Response(200, '{"id":"channel"}');
            }
        };

        (new Client('test-key', 'workspace', $transport))->onResponse($this->remember(...))->channels()->get('channel');

        self::assertSame([[], null], [$this->seen[0]->headers, $this->seen[0]->header('X-Access-Ends-At')]);
    }

    public function testTheDefaultTransportReadsTheHeadersOfTheFinalResponse(): void
    {
        $server = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($server);
        $port = (int) substr(strrchr((string) stream_socket_get_name($server, false), ':'), 1);
        $answer = "HTTP/1.1 103 Early Hints\r\nX-Early: yes\r\n\r\n"
            ."HTTP/1.1 200 OK\r\nX-Access-Ends-At:  2027-01-14T08:00:00Z \r\nRetry-After: 30\r\nX-Twice: a\r\nx-twice: b\r\nContent-Length: 2\r\nConnection: close\r\n\r\n{}";
        $worker = proc_open([PHP_BINARY, '-r', '$c = stream_socket_accept(fopen("php://fd/3", "r+"), 5); fread($c, 4096); fwrite($c, base64_decode($argv[1])); fclose($c);', base64_encode($answer)], [3 => $server], $pipes);
        self::assertIsResource($worker);

        try {
            $response = (new CurlTransport())->send('GET', "http://127.0.0.1:$port", [], null);
        } finally {
            proc_terminate($worker);
            proc_close($worker);
            fclose($server);
        }

        self::assertSame([200, '{}', '30'], [$response->status, $response->body, $response->retryAfter]);
        self::assertSame('2027-01-14T08:00:00Z', $response->header('X-Access-Ends-At'));
        self::assertSame('a, b', $response->header('X-Twice'));
        self::assertNull($response->header('X-Early'));
    }
}
