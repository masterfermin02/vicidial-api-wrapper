<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use VicidialApi\Support\Redactor;

final class RedactorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function texts(): iterable
    {
        yield 'password last in the URL' => ['timed out for http://h/agc/api.php?user=6666&pass=x%26y', 'timed out for http://h/agc/api.php?user=6666&pass=***REDACTED***'];
        yield 'password first' => ['GET /a?pass=x&user=6666', 'GET /a?pass=***REDACTED***&user=6666'];
        yield 'agent, phone and registration passwords' => ['/a?agent_pass=x&phone_pass=y&registration_password=z&list_id=101', '/a?agent_pass=***REDACTED***&phone_pass=***REDACTED***&registration_password=***REDACTED***&list_id=101'];
        yield 'upper case and tokens' => ['/a?PASS=x&api_key=y&access_token=z', '/a?PASS=***REDACTED***&api_key=***REDACTED***&access_token=***REDACTED***'];
        yield 'password in the host' => ['http://web:x@h:8080/a', 'http://web:***REDACTED***@h:8080/a'];
        yield 'password with a slash in the host' => ['Unable to parse URI: http://web:x/y@h/a?b=1', 'Unable to parse URI: http://web:***REDACTED***@h/a?b=1'];
        yield 'login rejected by the Non-Agent API' => ['ERROR: Login incorrect, please try again: |6666|x|BAD|', 'ERROR: Login incorrect, please try again: |6666|***REDACTED***|BAD|'];
        yield 'login rejected by the Agent API' => ["Invalid Username/Password: |6666|x|0|SELECT user='6666' and pass='x';|", "Invalid Username/Password: |6666|***REDACTED***|0|SELECT user='6666' and pass='***REDACTED***';|"];
        yield 'nothing to hide' => ['cURL error 28: Operation timed out for http://h:8080/a?user=6666&function=version', 'cURL error 28: Operation timed out for http://h:8080/a?user=6666&function=version'];
        yield 'text that is not UTF-8' => ["\xff /a?pass=x", "\xff /a?pass=***REDACTED***"];
    }

    /**
     * @dataProvider texts
     */
    public function test_text(string $text, string $expected): void
    {
        $this->assertSame($expected, Redactor::text($text));
    }

    public function test_values_masks_by_key_at_any_depth_and_keeps_the_rest(): void
    {
        $this->assertSame(
            ['user' => '6666', 'Pass' => '***REDACTED***', 'nested' => ['token' => '***REDACTED***', 'lead_id' => 5], 'secret' => null],
            Redactor::values(['user' => '6666', 'Pass' => 'x', 'nested' => ['token' => 'y', 'lead_id' => 5], 'secret' => null]),
        );
    }

    public function test_exception_keeps_the_object_and_cleans_errors_too(): void
    {
        $previous = new \TypeError('bad /a?pass=x');
        $exception = new \RuntimeException('failed /a?pass=x', 7, $previous);

        $this->assertSame($exception, Redactor::exception($exception));
        $this->assertSame('failed /a?pass=***REDACTED***', $exception->getMessage());
        $this->assertSame(7, $exception->getCode());
        $this->assertSame('bad /a?pass=***REDACTED***', $previous->getMessage());
    }
}
