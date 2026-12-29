<?php

declare(strict_types=1);

namespace VicidialApi\ValueObjects;

use SensitiveParameter;
use VicidialApi\Contracts\StringableContract;
use VicidialApi\Support\Redactor;

/**
 * @internal
 */
final class ApiKey implements StringableContract
{
    /**
     * Creates a new API token value object.
     */
    private function __construct(#[SensitiveParameter] public readonly string $apiKey)
    {
        // ..
    }

    public static function from(#[SensitiveParameter] string $apiKey): self
    {
        return new self($apiKey);
    }

    /**
     * {@inheritdoc}
     */
    public function toString(): string
    {
        return $this->apiKey;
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
