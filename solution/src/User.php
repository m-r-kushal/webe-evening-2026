<?php

declare(strict_types=1);

namespace App;

final class User
{
    public function __construct(
        public readonly string $name,
        public readonly int $age,
        public readonly string $address,
        public readonly string $email,
        public readonly Status $status,
        public readonly ?int $id = null,
    ) {}

    public function getDisplayName(): string
    {
        return strtoupper($this->name);
    }
}
