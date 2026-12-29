<?php

namespace VicidialApi;

use Closure;
use GuzzleHttp\Client as GuzzleClient;
use Http\Discovery\Psr18Client;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SensitiveParameter;
use VicidialApi\Exceptions\ConfigurationException;
use VicidialApi\Support\Redactor;
use VicidialApi\Transporters\HttpTransporter;
use VicidialApi\ValueObjects\ApiKey;
use VicidialApi\ValueObjects\BasicAuth;
use VicidialApi\ValueObjects\Transporter\BaseUri;
use VicidialApi\ValueObjects\Transporter\Headers;
use VicidialApi\ValueObjects\Transporter\QueryParams;

final class Factory
{
    /**
     * The API key for the requests.
     */
    private ?string $apiKey = null;

    private ?string $apiUser = null;

    private ?string $apiPass = null;

    private string $source = VicidialConfig::DEFAULT_SOURCE;

    /**
     * The HTTP client for the requests.
     */
    private ?ClientInterface $httpClient = null;

    /**
     * The base URI for the requests.
     */
    private ?string $baseUri = null;

    /**
     * The HTTP headers for the requests.
     *
     * @var array<string, string>
     */
    private array $headers = [];

    /**
     * The query parameters for the requests.
     *
     * @var array<string, string|int>
     */
    private array $queryParams = [];

    private ?Closure $streamHandler = null;

    private ?BasicAuth $basicAuth = null;

    /**
     * Sets the API key for the requests.
     */
    public function withApiKey(#[SensitiveParameter] string $apiKey): self
    {
        $this->apiKey = trim($apiKey);

        return $this;
    }

    public function withApiUser(string $apiUser): self
    {
        $this->apiUser = trim($apiUser);

        return $this;
    }

    public function withApiPass(#[SensitiveParameter] string $apiPass): self
    {
        $this->apiPass = trim($apiPass);

        return $this;
    }

    public function withSource(string $source): self
    {
        $this->source = trim($source);

        return $this;
    }

    /**
     * Sets the HTTP client for the requests.
     * If no client is provided the factory will try to find one using PSR-18 HTTP Client Discovery.
     */
    public function withHttpClient(ClientInterface $client): self
    {
        $this->httpClient = $client;

        return $this;
    }

    /**
     * Sets the stream handler for the requests. Not required when using Guzzle.
     */
    public function withStreamHandler(Closure $streamHandler): self
    {
        $this->streamHandler = $streamHandler;

        return $this;
    }

    /**
     * Sets the base URI for the requests.
     * If no URI is provided the factory will default to "localhost".
     */
    public function withBaseUri(string $baseUri): self
    {
        $this->baseUri = $baseUri;

        return $this;
    }

    /**
     * Adds a custom HTTP header to the requests.
     */
    public function withHttpHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    /**
     * Adds a custom query parameter to the request url.
     */
    public function withQueryParam(string $name, string $value): self
    {
        $this->queryParams[$name] = $value;

        return $this;
    }

    /**
     * Adds a basic auth to the request.
     */
    public function withBasicAuth(string $user, #[SensitiveParameter] string $pass): self
    {
        $this->basicAuth = new BasicAuth($user, $pass);

        return $this;
    }

    /**
     * Creates a new Vicidial Client.
     */
    public function make(): Client
    {
        $headers = Headers::create();

        if ($this->apiKey !== null) {
            $headers = Headers::withAuthorization(ApiKey::from($this->apiKey));
        }

        if ($this->basicAuth instanceof BasicAuth) {
            $headers = $headers->withBasicAuthorization($this->basicAuth);
        }

        foreach ($this->headers as $name => $value) {
            $headers = $headers->withCustomHeader($name, $value);
        }

        $baseUri = BaseUri::from($this->baseUri ?: 'localhost');

        $queryParams = QueryParams::create();
        foreach ($this->queryParams as $name => $value) {
            $queryParams = $queryParams->withParam($name, $value);
        }

        $queryParams = $queryParams->withParam('source', $this->source);

        if ($this->apiUser !== null && $this->apiPass !== null) {
            $queryParams = $queryParams->withParam('user', $this->apiUser);
            $queryParams = $queryParams->withParam('pass', $this->apiPass);
        }

        $client = $this->httpClient ??= Psr18ClientDiscovery::find();

        $sendAsync = $this->makeStreamHandler($client);

        $transporter = new HttpTransporter($client, $baseUri, $headers, $queryParams, $sendAsync);

        return new Client($transporter);
    }

    /**
     * Creates a new stream handler for "stream" requests.
     */
    private function makeStreamHandler(ClientInterface $client): Closure
    {
        if (! is_null($this->streamHandler)) {
            return $this->streamHandler;
        }

        if ($client instanceof GuzzleClient) {
            return fn (RequestInterface $request): ResponseInterface => $client->send($request, ['stream' => true]);
        }

        if ($client instanceof Psr18Client) {
            return fn (RequestInterface $request): ResponseInterface => $client->sendRequest($request);
        }

        return function (RequestInterface $_): never {
            throw new ConfigurationException('To use stream requests you must provide a stream handler closure via the factory.');
        };
    }

    /**
     * Keeps credentials out of var_dump(), print_r() and dd().
     *
     * @return array<int|string, mixed>
     */
    public function __debugInfo(): array
    {
        return Redactor::values((array) $this);
    }
}
