<?php

declare(strict_types=1);

namespace VicidialApi\Support;

use Error;
use Exception;
use ReflectionProperty;
use Throwable;

/**
 * Removes credentials from text, parameters and exceptions before they leave the wrapper.
 *
 * VICIdial takes the API password in the query string, so any message that quotes the URL carries it
 * (Guzzle 7 network errors, for example), and VICIdial repeats the password when it rejects a login.
 *
 * @internal
 */
final class Redactor
{
    private const MASK = '***REDACTED***';

    private const SENSITIVE_KEY = 'pass|api_?key|auth|token|secret';

    /**
     * Mask the credentials quoted in a text: sensitive URL parameters, the password of a
     * `user:password@host` address, and the password in a rejected VICIdial login.
     */
    public static function text(string $text): string
    {
        return preg_replace(
            [
                '/([?&][^=&\s]*(?:'.self::SENSITIVE_KEY.')[^=&\s]*=)[^&\s]*/i',
                '~((?:^|://)[^/\s:@?#]*:)(?!//)[^\s?#]*@~',
                '/((?:Invalid Username\/Password|Login incorrect[^:|]*): \|[^|\n]*\|)[^|\n]*/i',
                "/(\\bpass(?:_hash)?=')[^']*/",
            ],
            ['$1'.self::MASK, '$1'.self::MASK.'@', '$1'.self::MASK, '$1'.self::MASK],
            $text,
        ) ?? self::MASK;
    }

    /**
     * Mask the values whose key names a credential, at any depth, and the credentials quoted in the rest.
     *
     * @param  array<int|string, mixed>  $values
     * @return array<int|string, mixed>
     */
    public static function values(array $values): array
    {
        foreach ($values as $key => $value) {
            $values[$key] = match (true) {
                $value === null => null,
                preg_match('/'.self::SENSITIVE_KEY.'/i', self::name($key)) === 1 => self::MASK,
                is_array($value) => self::values($value),
                is_string($value) => self::text($value),
                default => $value,
            };
        }

        return $values;
    }

    /**
     * Clean the message of an exception and of all its previous exceptions.
     *
     * It is done in place, so callers keep the original exception classes, response and trace.
     *
     * @template T of Throwable
     *
     * @param  T  $exception
     * @return T
     */
    public static function exception(Throwable $exception): Throwable
    {
        for ($current = $exception; $current instanceof Throwable; $current = $current->getPrevious()) {
            $message = self::text($current->getMessage());

            if ($message !== $current->getMessage()) {
                (new ReflectionProperty($current instanceof Error ? Error::class : Exception::class, 'message'))->setValue($current, $message);
            }
        }

        return $exception;
    }

    /**
     * Name of a property as `(array) $object` writes it ("\0Class\0name" when private).
     */
    private static function name(int|string $key): string
    {
        $parts = explode("\0", (string) $key);

        return end($parts);
    }
}
