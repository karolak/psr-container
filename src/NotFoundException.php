<?php

declare(strict_types=1);

namespace Karolak\PsrContainer;

use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

final class NotFoundException extends RuntimeException implements NotFoundExceptionInterface
{
    /**
     * @param string $id
     * @return self
     */
    public static function with(string $id): self
    {
        return new self(sprintf('Container entry not found for service "%s".', $id));
    }
}