<?php
declare(strict_types=1);

namespace App\Core;

/** Objet de transport : un contrôleur API renvoie données + code HTTP. */
final class ApiResult
{
    public function __construct(
        public readonly mixed $data = null,
        public readonly int $status = 200,
        public readonly array $meta = []
    ) {}

    public static function ok(mixed $data, array $meta = []): self
    {
        return new self($data, 200, $meta);
    }

    public static function created(mixed $data): self
    {
        return new self($data, 201);
    }

    public static function noContent(): self
    {
        return new self(null, 204);
    }
}
