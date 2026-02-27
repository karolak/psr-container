<?php

declare(strict_types=1);

namespace Karolak\PsrContainer;

use Psr\Container\ContainerExceptionInterface;
use RuntimeException;
use Throwable;

final class ContainerException extends RuntimeException implements ContainerExceptionInterface
{
    /**
     * @param string $id
     * @param Throwable|null $previous
     * @return self
     */
    public static function with(string $id, ?Throwable $previous = null): self
    {
        return new self(
            sprintf('Error creating service "%s": %s.', $id, $previous?->getMessage() ?? 'unknown'),
            0,
            $previous
        );
    }
}