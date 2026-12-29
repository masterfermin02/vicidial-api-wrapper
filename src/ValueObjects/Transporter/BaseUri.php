<?php

declare(strict_types=1);

namespace VicidialApi\ValueObjects\Transporter;

use VicidialApi\Contracts\StringableContract;
use VicidialApi\Support\Redactor;

/**
 * @internal
 */
final class BaseUri implements StringableContract
{
    /**
     * Creates a new Base URI value object.
     */
    private function __construct(private readonly string $baseUri)
    {
        // ..
    }

    /**
     * Creates a new Base URI value object.
     */
    public static function from(string $baseUri): self
    {
        return new self($baseUri);
    }

    /**
     * {@inheritdoc}
     */
    public function toString(): string
    {
        foreach (['http://', 'https://'] as $protocol) {
            if (str_starts_with($this->baseUri, $protocol)) {
                return "{$this->baseUri}/";
            }
        }

        return "https://{$this->baseUri}/";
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
