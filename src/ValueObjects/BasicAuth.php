<?php

namespace VicidialApi\ValueObjects;

use SensitiveParameter;
use VicidialApi\Support\Redactor;

final class BasicAuth
{
    public function __construct(
        public readonly string $username,
        #[SensitiveParameter]
        public readonly string $password,
    ) {}

    public static function from(string $username, #[SensitiveParameter] string $password): self
    {
        return new self($username, $password);
    }

    public function encode(): string
    {
        return base64_encode("{$this->username}:{$this->password}");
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
