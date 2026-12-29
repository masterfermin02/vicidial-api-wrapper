<?php

declare(strict_types=1);

namespace Tests\Contract;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Log\AbstractLogger;
use Tests\Mocks\MockPsrClient;
use Throwable;
use VicidialApi;
use VicidialApi\Client;
use VicidialApi\Exceptions\RetryException;
use VicidialApi\Exceptions\TransportException;
use VicidialApi\Exceptions\VicidialException;
use VicidialApi\Transporters\HttpTransporter;
use VicidialApi\ValueObjects\RetryConfig;
use VicidialApi\ValueObjects\Transporter\BaseUri;
use VicidialApi\ValueObjects\Transporter\Headers;
use VicidialApi\ValueObjects\Transporter\Payload;
use VicidialApi\ValueObjects\Transporter\QueryParams;
use VicidialApi\VicidialClient;
use VicidialApi\VicidialConfig;

/**
 * No credential may reach an exception (message, previous exceptions, string form) or the PSR-3 log.
 *
 * VICIdial takes the password in the query string, and HTTP clients put the URL in their messages:
 * Guzzle 7 does, Guzzle 8 does not. The messages are therefore built here the way Guzzle 7 writes
 * them, so the tests prove the same thing whichever version is installed.
 */
final class CredentialLeakTest extends TestCase
{
    private const PASS = 'S3cr&t Pa$s/x';

    private const AGENT_PASS = 'AgentPw9';

    private const HOST_PASS = 'HostPw9';

    /** @var AbstractLogger&object{records: list<string>} */
    private AbstractLogger $logger;

    protected function setUp(): void
    {
        $this->logger = new class extends AbstractLogger
        {
            /** @var list<string> */
            public array $records = [];

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = $level.' '.$message.' '.json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            }
        };
    }

    /**
     * @return iterable<string, array{callable(VicidialClient): mixed}>
     */
    public static function apis(): iterable
    {
        yield 'agent' => [fn (VicidialClient $client) => $client->agent()->hangup('1000')];
        yield 'agent response' => [fn (VicidialClient $client) => $client->agent()->hangupResponse('1000')];
        yield 'non-agent' => [fn (VicidialClient $client) => $client->admin()->addUser(['agent_user' => '1000', 'agent_pass' => self::AGENT_PASS])];
        yield 'non-agent response' => [fn (VicidialClient $client) => $client->admin()->addUserResponse(['agent_user' => '1000', 'agent_pass' => self::AGENT_PASS])];
        yield 'remote agent' => [fn (VicidialClient $client) => $client->remoteAgent()->hangUp('1000', ['status' => 'A'])];
    }

    /**
     * @dataProvider apis
     */
    public function test_network_error_does_not_leak(callable $call): void
    {
        $exception = $this->catch(fn () => $call($this->client(self::connectError())));

        $this->assertInstanceOf(TransportException::class, $exception);
        $this->assertInstanceOf(ConnectException::class, $exception->getPrevious());
        $this->assertStringContainsString('cURL error 7', $exception->getMessage());
        $this->assertStringContainsString('user=6666', $exception->getMessage());
        $this->assertStringContainsString('function=', $exception->getMessage());
        $this->assertNoLeak($exception);
    }

    /**
     * @dataProvider apis
     */
    public function test_exhausted_retries_do_not_leak(callable $call): void
    {
        $exception = $this->catch(fn () => $call($this->client(self::connectError(), 'vicidial.test', self::retry())));

        $this->assertInstanceOf(RetryException::class, $exception);
        $this->assertNoLeak($exception);
    }

    public function test_http_error_on_a_stream_does_not_leak(): void
    {
        $error = fn (RequestInterface $request) => throw new ServerException(
            "Server error: `GET {$request->getUri()}` resulted in a `500 Internal Server Error` response:\nERROR: Login incorrect, please try again: |6666|".self::PASS.'|BAD|',
            $request,
            new Response(500, ['Content-Type' => 'text/plain'], 'boom'),
        );

        foreach ([new RetryConfig, self::retry()] as $retryConfig) {
            $exception = $this->catch(fn () => $this->transporter($error, $retryConfig)->requestStream(self::payload()));

            $this->assertInstanceOf(VicidialException::class, $exception);
            $this->assertStringContainsString('500 Internal Server Error', $exception->getMessage());
            $this->assertNoLeak($exception);
        }
    }

    public function test_exception_that_is_not_a_psr18_exception_does_not_leak(): void
    {
        $error = fn (RequestInterface $request) => throw new \LogicException("Cannot open {$request->getUri()}");

        $exception = $this->catch(fn () => $this->transporter($error)->requestStream(self::payload()));

        $this->assertInstanceOf(\LogicException::class, $exception);
        $this->assertNoLeak($exception);
    }

    public function test_every_previous_exception_is_cleaned(): void
    {
        $error = function (RequestInterface $request): never {
            $socket = new \RuntimeException("fopen({$request->getUri()}): Failed to open stream");

            throw new ConnectException("Connection refused for URI {$request->getUri()}", $request, $socket);
        };

        $exception = $this->catch(fn () => $this->transporter($error)->requestStream(self::payload()));

        $this->assertInstanceOf(\RuntimeException::class, $exception->getPrevious()?->getPrevious());
        $this->assertNoLeak($exception);
    }

    public function test_json_error_that_repeats_the_url_does_not_leak(): void
    {
        $body = json_encode(['error' => ['message' => 'Bad request /agc/api.php?user=6666&pass='.urlencode(self::PASS).'&function=version', 'code' => 1]], JSON_THROW_ON_ERROR);
        $client = new MockPsrClient([new Response(500, ['Content-Type' => 'application/json'], $body)]);
        $config = new VicidialConfig(host: 'vicidial.test', user: '6666', pass: self::PASS, logger: $this->logger);

        $exception = $this->catch(fn () => VicidialClient::make($config, $client)->agent()->hangup('1000'));

        $this->assertStringContainsString('Bad request', $exception->getMessage());
        $this->assertNoLeak($exception);
    }

    public function test_host_that_cannot_be_parsed_does_not_leak(): void
    {
        $exception = $this->catch(fn () => $this->client(self::connectError(), 'vicidial.test:abc')->agent()->hangup('1000'));

        $this->assertStringContainsString('vicidial.test:abc', $exception->getMessage());
        $this->assertNoLeak($exception);
    }

    public function test_credentials_in_the_host_are_not_logged(): void
    {
        $this->client(fn () => new Response(200, [], 'SUCCESS: ok'), 'web:'.self::HOST_PASS.'@vicidial.test')->agent()->hangup('1000');

        $this->assertStringContainsString('vicidial.test/agc/api.php', implode("\n", $this->logger->records));
        $this->assertLogIsClean();
    }

    public function test_legacy_client_does_not_leak(): void
    {
        $client = VicidialApi::factory()
            ->withBaseUri('http://vicidial.test')
            ->withApiUser('6666')
            ->withApiPass(self::PASS)
            ->withHttpClient($this->http(self::connectError()))
            ->make();

        $this->assertInstanceOf(Client::class, $client);
        $this->assertNoLeak($this->catch(fn () => $client->agent()->hangup('1000')));
    }

    public function test_the_password_is_still_sent(): void
    {
        $sent = null;
        $this->client(function (RequestInterface $request) use (&$sent): Response {
            $sent = $request;

            return new Response(200, [], 'SUCCESS: ok');
        })->agent()->hangup('1000');

        $this->assertInstanceOf(RequestInterface::class, $sent);
        parse_str($sent->getUri()->getQuery(), $query);
        $this->assertSame(self::PASS, $query['pass']);
    }

    /**
     * What Guzzle 7 throws when the server does not answer.
     *
     * @return callable(RequestInterface): never
     */
    private static function connectError(): callable
    {
        return fn (RequestInterface $request) => throw new ConnectException(
            "cURL error 7: Failed to connect to vicidial.test port 80: Couldn't connect to server (see https://curl.se/libcurl/c/libcurl-errors.html) for {$request->getUri()}",
            $request,
        );
    }

    private static function retry(): RetryConfig
    {
        return RetryConfig::custom(maxAttempts: 2, initialDelayMs: 0, maxDelayMs: 0);
    }

    private static function payload(): Payload
    {
        return Payload::retrieveWithParameters('agc/api.php', ['function' => 'version']);
    }

    private function http(callable $handler): \GuzzleHttp\Client
    {
        return new \GuzzleHttp\Client(['handler' => fn (RequestInterface $request) => Create::promiseFor($handler($request))]);
    }

    private function client(callable $handler, string $host = 'vicidial.test', ?RetryConfig $retryConfig = null): VicidialClient
    {
        return VicidialClient::make(
            new VicidialConfig(host: $host, user: '6666', pass: self::PASS, retryConfig: $retryConfig, logger: $this->logger),
            $this->http($handler),
        );
    }

    private function transporter(callable $streamHandler, RetryConfig $retryConfig = new RetryConfig): HttpTransporter
    {
        return new HttpTransporter(
            client: new MockPsrClient,
            baseUri: BaseUri::from('http://vicidial.test'),
            headers: Headers::create(),
            queryParams: QueryParams::create()->withParam('user', '6666')->withParam('pass', self::PASS),
            streamHandler: $streamHandler(...),
            retryConfig: $retryConfig,
            logger: $this->logger,
        );
    }

    private function catch(callable $call): Throwable
    {
        try {
            $call();
        } catch (Throwable $throwable) {
            return $throwable;
        }

        $this->fail('expected an exception');
    }

    private function assertNoLeak(Throwable $exception): void
    {
        $chain = '';
        for ($current = $exception; $current instanceof Throwable; $current = $current->getPrevious()) {
            $chain .= $current->getMessage()."\n";
        }

        $this->assertClean($chain);
        $this->assertClean((string) $exception);
        $this->assertLogIsClean();
    }

    private function assertLogIsClean(): void
    {
        $this->assertClean(implode("\n", $this->logger->records));
    }

    private function assertClean(string $text): void
    {
        foreach ([self::PASS, urlencode(self::PASS), rawurlencode(self::PASS), 'S3cr', self::AGENT_PASS, self::HOST_PASS] as $secret) {
            $this->assertStringNotContainsString($secret, $text);
        }
    }
}
