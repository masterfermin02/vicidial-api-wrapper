<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;
use SensitiveParameterValue;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;
use Throwable;
use VicidialApi;
use VicidialApi\Exceptions\ConfigurationException;
use VicidialApi\ValueObjects\ApiKey;
use VicidialApi\ValueObjects\BasicAuth;
use VicidialApi\VicidialClient;
use VicidialApi\VicidialConfig;

/**
 * Credentials stay out of var_dump() / print_r() / dd() and out of the arguments kept in stack traces.
 */
final class DebugOutputTest extends TestCase
{
    private const SECRETS = ['S3cretPw', 'BasicPw9', 'KeyPw9', 'HostPw9'];

    /**
     * @return iterable<string, array{object}>
     */
    public static function objects(): iterable
    {
        $config = VicidialConfig::createWithBasicAuth('web:HostPw9@vicidial.test', '6666', 'S3cretPw', 'web', 'BasicPw9');
        $factory = VicidialApi::factory()->withApiUser('6666')->withApiPass('S3cretPw')->withApiKey('KeyPw9')->withBasicAuth('web', 'BasicPw9')->withBaseUri('http://web:HostPw9@vicidial.test');

        yield 'config' => [$config];
        yield 'client' => [VicidialClient::make($config)];
        yield 'factory' => [$factory];
        yield 'legacy client' => [$factory->make()];
    }

    /**
     * @dataProvider objects
     */
    public function test_dumps_do_not_show_credentials(object $object): void
    {
        $this->assertMasked(self::varDump($object));
        $this->assertMasked(print_r($object, true));
        $this->assertMasked((string) (new CliDumper)->dump((new VarCloner)->cloneVar($object), true));
    }

    /**
     * Their properties are public, so Symfony's dumper shows them whatever __debugInfo() says.
     */
    public function test_native_dumps_of_the_value_objects_do_not_show_credentials(): void
    {
        foreach ([new BasicAuth('web', 'BasicPw9'), ApiKey::from('KeyPw9')] as $object) {
            $this->assertMasked(self::varDump($object));
            $this->assertMasked(print_r($object, true));
        }
    }

    public function test_getters_still_return_the_credentials(): void
    {
        $config = VicidialConfig::createWithBasicAuth('vicidial.test', '6666', 'S3cretPw', 'web', 'BasicPw9');

        $this->assertSame('S3cretPw', $config->getPass());
        $this->assertSame('BasicPw9', $config->getBasicAuthPass());
    }

    /**
     * @return iterable<string, array{callable(): mixed}>
     */
    public static function invalidConfigs(): iterable
    {
        yield 'constructor' => [fn () => new VicidialConfig(host: 'h', user: 'u', pass: 'S3cretPw', protocol: 'ftp', basicAuthPass: 'BasicPw9')];
        yield 'create' => [fn () => VicidialConfig::create(host: 'h', user: 'u', pass: 'S3cretPw', timeout: 0)];
        yield 'createWithBasicAuth' => [fn () => VicidialConfig::createWithBasicAuth('h', 'u', 'S3cretPw', 'web', 'BasicPw9', 'ftp')];
        yield 'fromArray' => [fn () => VicidialConfig::fromArray(['host' => 'h', 'user' => 'u', 'pass' => 'S3cretPw', 'protocol' => 'ftp'])];
    }

    /**
     * @dataProvider invalidConfigs
     */
    public function test_stack_trace_arguments_do_not_hold_credentials(callable $call): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');

        try {
            $call();
            $this->fail('expected ConfigurationException');
        } catch (Throwable $throwable) {
            $this->assertInstanceOf(ConfigurationException::class, $throwable);
            $arguments = array_merge(...array_map(
                fn (array $frame): array => str_starts_with($frame['class'] ?? '', VicidialConfig::class) ? ($frame['args'] ?? []) : [],
                $throwable->getTrace(),
            ));

            $this->assertNotEmpty(array_filter($arguments, fn (mixed $argument): bool => $argument instanceof SensitiveParameterValue));
            foreach (self::SECRETS as $secret) {
                $this->assertStringNotContainsString($secret, print_r(array_filter($arguments, fn (mixed $argument): bool => ! $argument instanceof SensitiveParameterValue), true));
            }
        } finally {
            ini_set('zend.exception_ignore_args', (string) $previous);
        }
    }

    private static function varDump(object $object): string
    {
        ob_start();
        var_dump($object);

        return (string) ob_get_clean();
    }

    private function assertMasked(string $output): void
    {
        $this->assertStringContainsString('***REDACTED***', $output);

        foreach ([...self::SECRETS, base64_encode('web:BasicPw9')] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }
}
