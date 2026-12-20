<?php

/*
 * This file is part of the Sylius Product Document package.
 *
 * (c) bitExpert AG
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
declare(strict_types=1);

namespace Tests\BitExpert\SyliusProductDocumentPlugin\Unit\DependencyInjection;

use BitExpert\SyliusProductDocumentPlugin\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

final class ConfigurationTest extends TestCase
{
    #[Test]
    public function itUsesDefaultUploadRestrictions(): void
    {
        $config = $this->process([]);

        self::assertSame(Configuration::DEFAULT_MIME_TYPES, $config['upload']['mime_types']);
        self::assertSame('10M', $config['upload']['max_size']);
    }

    #[Test]
    public function itReplacesTheDefaultsWithConfiguredValues(): void
    {
        $config = $this->process([
            ['upload' => ['mime_types' => ['application/pdf', 'application/zip'], 'max_size' => '2M']],
        ]);

        self::assertSame(['application/pdf', 'application/zip'], $config['upload']['mime_types']);
        self::assertSame('2M', $config['upload']['max_size']);
    }

    #[Test]
    public function itUsesTheLastConfiguredMimeTypeListInsteadOfMergingThem(): void
    {
        $config = $this->process([
            ['upload' => ['mime_types' => ['application/pdf', 'image/png']]],
            ['upload' => ['mime_types' => ['application/pdf']]],
        ]);

        self::assertSame(['application/pdf'], $config['upload']['mime_types']);
    }

    #[Test]
    public function itAcceptsMaxSizeInBytes(): void
    {
        self::assertSame(5242880, $this->process([['upload' => ['max_size' => 5242880]]])['upload']['max_size']);
    }

    #[Test]
    public function itRejectsAnEmptyMimeTypeList(): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['upload' => ['mime_types' => []]]]);
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidMaxSizeProvider(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'float' => [1.5];
        yield 'boolean' => [true];
        yield 'unknown unit' => ['10X'];
        yield 'no number' => ['large'];
    }

    #[Test]
    #[DataProvider('invalidMaxSizeProvider')]
    public function itRejectsAnInvalidMaxSize(mixed $maxSize): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process([['upload' => ['max_size' => $maxSize]]]);
    }

    /**
     * @param array<mixed> $configs
     *
     * @return array{upload: array{mime_types: list<string>, max_size: positive-int|string}}
     */
    private function process(array $configs): array
    {
        /** @var array{upload: array{mime_types: list<string>, max_size: positive-int|string}} $config */
        $config = (new Processor())->processConfiguration(new Configuration(), $configs);

        return $config;
    }
}
