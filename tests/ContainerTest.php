<?php

declare(strict_types=1);

namespace Karolak\PsrContainer\Tests;

use Karolak\PsrContainer\Container;
use Karolak\PsrContainer\ContainerException;
use Karolak\PsrContainer\NotFoundException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;
use stdClass;
use TypeError;

#[CoversClass(Container::class)]
#[CoversClass(NotFoundException::class)]
#[CoversClass(ContainerException::class)]
final class ContainerTest extends TestCase
{
    #[Test]
    public function testContainerImplementsContainerInterface(): void
    {
        // given
        $container = new Container();

        // then
        $this->assertInstanceOf(ContainerInterface::class, $container);
    }

    #[Test]
    public function testContainerExceptionImplementsPsrInterface(): void
    {
        // given
        $exception = ContainerException::with('test');

        // then
        $this->assertInstanceOf(ContainerExceptionInterface::class, $exception);
    }

    #[Test]
    public function testNotFoundExceptionImplementsPsrInterfaces(): void
    {
        // given
        $exception = NotFoundException::with('test');

        // then
        $this->assertInstanceOf(NotFoundExceptionInterface::class, $exception);
    }

    #[Test]
    public function testHasReturnsFalseForUnknownService(): void
    {
        // given
        $container = new Container();

        // when
        $result = $container->has('unknown');

        // then
        $this->assertFalse($result);
    }

    #[Test]
    public function testHasReturnsTrueForRegisteredService(): void
    {
        // given
        $container = new Container(
            [
                'service' => static fn (): stdClass => new stdClass()
            ]
        );

        // when
        $result = $container->has('service');

        // then
        $this->assertTrue($result);
    }

    #[Test]
    public function testHasReturnsTrueAfterServiceResolved(): void
    {
        // given
        $container = new Container([
            'service' => static fn (): stdClass => new stdClass()
        ]);

        // when
        $container->get('service');
        $result = $container->has('service');

        // then
        $this->assertTrue($result);
    }

    #[Test]
    public function testGetResolvesServiceFromFactory(): void
    {
        // given
        $object = new stdClass();
        $container = new Container(
            [
                'service' => static fn (): stdClass => $object
            ]
        );

        // when
        $result = $container->get('service');

        // then
        $this->assertSame($object, $result);
    }

    #[Test]
    public function testGetReturnsSameInstanceOnSubsequentCalls(): void
    {
        // given
        $container = new Container(
            [
                'service' => static fn (): stdClass => new stdClass()
            ]
        );

        // when
        /** @var stdClass $first */
        $first = $container->get('service');
        /** @var stdClass $second */
        $second = $container->get('service');

        // then
        $this->assertSame($first, $second);
    }

    #[Test]
    public function testGetReturnsNullWhenFactoryReturnsNull(): void
    {
        // given
        $container = new Container([
            'nullable' => static fn (): mixed => null
        ]);

        // when
        $result = $container->get('nullable');

        // then
        $this->assertNull($result);
    }

    #[Test]
    public function testGetReturnsSameNullOnSubsequentCalls(): void
    {
        // given
        $callCount = 0;
        $container = new Container([
            'nullable' => static function () use (&$callCount): mixed {
                $callCount++;

                return null;
            }
        ]);

        // when
        $container->get('nullable');
        $container->get('nullable');

        // then
        $this->assertSame(1, $callCount);
    }

    #[Test]
    public function testGetThrowsNotFoundExceptionForUnknownService(): void
    {
        // expect
        $this->expectException(NotFoundException::class);

        // given
        $container = new Container();

        // when
        $container->get('unknown');
    }

    #[Test]
    public function testGetThrowsContainerExceptionWhenFactoryFails(): void
    {
        // expect
        $this->expectException(ContainerException::class);

        // given
        $container = new Container(
            [
                'broken' => static fn (): never => throw new RuntimeException('factory error')
            ]
        );

        // when
        $container->get('broken');
    }

    #[Test]
    public function testGetThrowsContainerExceptionWithProperMessageAndPrevious(): void
    {
        // given
        $previous = new RuntimeException('something went wrong');
        $container = new Container([
            'broken' => static fn (): never => throw $previous
        ]);

        // when
        try {
            $container->get('broken');
            $this->fail('Expected ContainerException was not thrown.');
        } catch (ContainerException $e) {
            // then
            $this->assertStringContainsString('broken', $e->getMessage());
            $this->assertStringContainsString('something went wrong', $e->getMessage());
            $this->assertSame($previous, $e->getPrevious());
        }
    }

    #[Test]
    public function testGetWrapsPhpErrorsInContainerException(): void
    {
        // expect
        $this->expectException(ContainerException::class);

        // given
        $container = new Container([
            'broken' => static fn (): never => throw new TypeError('type error occurred')
        ]);

        // when
        $container->get('broken');
    }

    #[Test]
    public function testFactoryReceivesContainerInstance(): void
    {
        // given
        $container = new Container([
            'dep' => static fn (): string => 'dependency',
            'service' => static function (Container $c): string {
                /** @var string $dep */
                $dep = $c->get('dep');

                return $dep . '_resolved';
            }
        ]);

        // when
        $result = $container->get('service');

        // then
        $this->assertSame('dependency_resolved', $result);
    }
}
