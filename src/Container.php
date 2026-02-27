<?php

declare(strict_types=1);

namespace Karolak\PsrContainer;

use Closure;
use Override;
use Psr\Container\ContainerInterface;
use Throwable;

final class Container implements ContainerInterface
{
    /** @var array<string,mixed> */
    private array $instances = [];

    /**
     * @param array<string,Closure> $factories
     */
    public function __construct(private array $factories = [])
    {
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        if (false === isset($this->factories[$id])) {
            throw NotFoundException::with($id);
        }

        try {
            $this->instances[$id] = ($this->factories[$id])($this);
        } catch (Throwable $e) {
            throw ContainerException::with($id, $e);
        }

        return $this->instances[$id];
    }

    /**
     * @inheritdoc
     */
    #[Override]
    public function has(string $id): bool
    {
        return isset($this->factories[$id]);
    }
}